<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Board;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;
use Ludo\Rules\RuleException;
use Ludo\Rules\TurnStep;

/**
 * Trouve les pouvoirs permis (Coup de bouclier, Échange) et leurs cibles. C'est le
 * seul endroit où ils sont calculés : l'aperçu envoyé au joueur (turn.powers), le
 * contrôle de sa demande et le pouvoir joué viennent tous d'ici, comme MoveFinder
 * pour les déplacements.
 */
final class PowerFinder
{
    /**
     * Pouvoirs utilisables maintenant par le joueur actif : seulement pendant
     * « roll », avant le premier lancer du tour, si aucun pouvoir n'a servi.
     *
     * @return list<PowerOption> dans l'ordre des personnages ; seulement ceux qui ont une cible
     */
    public static function available(GameState $state): array
    {
        $turn = $state->turn;

        if ($turn === null || $turn->step !== TurnStep::Roll || $turn->hasRolled || $turn->powerUsed) {
            return [];
        }

        $player = $state->activePlayer();
        $options = [];

        foreach (Power::cases() as $power) {
            $targets = [];

            // Cibles dans l'ordre des places, puis des personnages.
            foreach ($state->players as $target) {
                foreach (array_keys($target->pawns) as $targetPawn) {
                    $result = self::attempt($state, $player, $power, $target, $targetPawn);

                    if ($result instanceof PowerTarget) {
                        $targets[] = $result;
                    }
                }
            }

            if ($targets !== []) {
                $options[] = new PowerOption($power, $power->character(), $targets);
            }
        }

        return $options;
    }

    /**
     * Résultat du pouvoir demandé par le joueur actif. L'étape du tour a déjà été
     * contrôlée par le moteur.
     *
     * @throws RuleException ILLEGAL_POWER, avec la raison du refus
     */
    public static function one(
        GameState $state,
        Power $power,
        int $pawn,
        int $targetPlayerId,
        int $targetPawn,
    ): PowerTarget {
        $player = $state->activePlayer();
        $target = $state->presentPlayer($targetPlayerId);

        $result = match (true) {
            $state->turn->powerUsed => 'Vous avez déjà utilisé un pouvoir pendant ce tour.',
            $pawn !== $power->character() => self::wrongCharacter($power),
            $target === null || !array_key_exists($targetPawn, $target->pawns) => "Le personnage visé n'existe pas.",
            default => self::attempt($state, $player, $power, $target, $targetPawn),
        };

        if (is_string($result)) {
            throw new RuleException(RuleException::ILLEGAL_POWER, $result);
        }

        return $result;
    }

    /**
     * Contrôle une cible, dans un ordre qui donne la raison la plus utile au joueur.
     *
     * @return PowerTarget|string le résultat, ou la raison du refus
     */
    private static function attempt(
        GameState $state,
        PlayerState $player,
        Power $power,
        PlayerState $target,
        int $targetPawn,
    ): PowerTarget|string {
        $pawn = $power->character();
        $isOpponent = $target->seat !== $player->seat;
        $from = $player->pawns[$pawn];
        $targetFrom = $target->pawns[$targetPawn];

        if (!Board::isOnCircuit($from)) {
            return ucfirst("{$power->characterLabel()} doit être sur le circuit pour utiliser son pouvoir.");
        }

        if (!$isOpponent && $targetPawn === $pawn) {
            return 'Un personnage ne peut pas se viser lui-même.';
        }

        if (!Board::isOnCircuit($targetFrom)) {
            return "Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée).";
        }

        if ($power === Power::ShieldBash && !$isOpponent) {
            return 'Le Coup de bouclier vise seulement un adversaire.';
        }

        $distance = Board::distance(
            Board::circuitSquare($player->seat, $from),
            Board::circuitSquare($target->seat, $targetFrom),
        );
        $outOfRange = self::outOfRange($power, $distance);

        if ($outOfRange !== null) {
            return $outOfRange;
        }

        if ($isOpponent && Board::isSafeSquare(Board::circuitSquare($target->seat, $targetFrom))) {
            return 'Le personnage visé est sur une case protégée : les pouvoirs adverses ne peuvent pas le viser.';
        }

        if ($isOpponent && ArcaneShield::covers($target, $targetPawn)) {
            return 'Le personnage visé est protégé par la Protection arcanique de son Mage.';
        }

        return match ($power) {
            Power::ShieldBash => ShieldBash::effect($state, $player, $target, $targetPawn),
            Power::Swap => Swap::effect($player, $target, $targetPawn),
        };
    }

    /**
     * Raison du refus quand un autre personnage demande ce pouvoir.
     */
    private static function wrongCharacter(Power $power): string
    {
        return ucfirst("seul {$power->characterLabel()} peut utiliser {$power->label()}.");
    }

    /**
     * Raison du refus si la cible n'est pas à la bonne distance, sinon null.
     */
    private static function outOfRange(Power $power, int $distance): ?string
    {
        return match ($power) {
            Power::ShieldBash => $distance === GameRules::SHIELD_BASH_DISTANCE
                ? null
                : 'Hors de portée : le Coup de bouclier vise un adversaire sur une case voisine, devant ou derrière.',
            Power::Swap => match (true) {
                $distance < GameRules::SWAP_MIN_DISTANCE
                    => "Ce personnage est sur la même case que votre Mage : l'échange ne changerait rien.",
                $distance > GameRules::SWAP_RANGE => sprintf(
                    "Hors de portée : l'Échange téléporté vise un personnage à %d cases ou moins.",
                    GameRules::SWAP_RANGE,
                ),
                default => null,
            },
        };
    }
}
