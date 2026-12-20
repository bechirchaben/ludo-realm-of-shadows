<?php

declare(strict_types=1);

namespace Ludo\Rules\Night;

use Ludo\Rules\Board;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\ArcaneShield;
use Ludo\Rules\Powers\Cooldown;
use Ludo\Rules\Powers\Power;
use Ludo\Rules\Powers\PowerOption;
use Ludo\Rules\PushBack;
use Ludo\Rules\Randomness;
use Ludo\Rules\RuleException;

/**
 * Coup de bouclier à l'aveugle (règle 35) : la nuit, le Chevalier frappe la case
 * juste devant ou juste derrière lui, sans voir qui s'y trouve. S'il y a des
 * adversaires qu'on peut viser, UN seul, tiré au hasard par le serveur, recule de
 * 3 cases comme le jour (voir PushBack). Le pouvoir du tour est utilisé dans tous
 * les cas, et le Chevalier ne sait jamais s'il a touché.
 */
final class BlindBash
{
    /**
     * Le pouvoir proposé la nuit : dès que le Chevalier est sur le circuit (l'étape
     * du tour et le pouvoir libre sont contrôlés par PowerFinder).
     */
    public static function option(PlayerState $player): ?PowerOption
    {
        $isOnCircuit = Board::isOnCircuit($player->pawns[GameRules::KNIGHT]);

        return $isOnCircuit ? new PowerOption(Power::ShieldBash, GameRules::KNIGHT, [], blind: true) : null;
    }

    /**
     * Frappe à l'aveugle, déjà demandée pendant « roll » avant le premier lancer.
     *
     * @param GameState $state copie de l'état, modifiée ici
     * @param Randomness $random le hasard du moteur, pour tirer le repoussé
     * @throws RuleException ILLEGAL_POWER, avec la raison du refus
     */
    public static function apply(GameState $state, int $pawn, Side $side, Randomness $random): GameEvent
    {
        $player = $state->activePlayer();
        $refusal = match (true) {
            $state->turn->powerUsed => 'Vous avez déjà utilisé un pouvoir pendant ce tour.',
            $pawn !== GameRules::KNIGHT => 'Seul le Chevalier peut utiliser le Coup de bouclier.',
            Cooldown::refusal($player, Power::ShieldBash) !== null => Cooldown::refusal($player, Power::ShieldBash),
            self::option($player) === null => 'Le Chevalier doit être sur le circuit pour utiliser son pouvoir.',
            default => null,
        };

        if ($refusal !== null) {
            throw new RuleException(RuleException::ILLEGAL_POWER, $refusal);
        }

        $knight = $player->pawns[GameRules::KNIGHT];
        $candidates = self::candidates($state, $player, self::struckSquare($player, $side));
        $hit = $candidates === [] ? null : $candidates[$random->between(0, count($candidates) - 1)];
        $state->turn->powerUsed = true;
        $truth = [
            'power' => Power::ShieldBash->value, 'pawn' => GameRules::KNIGHT, 'side' => $side->value, 'blind' => true,
            'target' => null, 'from' => $knight, 'to' => $knight, 'targetFrom' => null, 'targetTo' => null,
            'captured' => [], 'resisted' => [],
        ];

        if ($hit !== null) {
            [$target, $targetPawn] = $hit;
            $push = PushBack::of($state, $target, $targetPawn, GameRules::SHIELD_BASH_PUSH);
            $truth = array_replace($truth, [
                'target' => ['playerId' => $target->id, 'pawn' => $targetPawn],
                'targetFrom' => $target->pawns[$targetPawn],
                'targetTo' => $push->targetTo,
                'captured' => $push->captured,
                'resisted' => $push->resisted,
            ]);
            $target->pawns[$targetPawn] = $push->targetTo;

            foreach ($push->captured as $victim) {
                $state->presentPlayer($victim['playerId'])->pawns[$victim['pawn']] = null;
            }
        }

        $event = new GameEvent(EventType::PowerUsed, $player->id, $truth);

        // Le tirage est gardé pour le rejeu : le personnage repoussé, ou null.
        return NightEvents::veiled($state, $event, fn (?int $reader) => self::seenBy($truth, $player->id, $reader), [
            'target' => $truth['target'],
        ]);
    }

    /**
     * Case commune frappée, ou null : devant la case 54, c'est l'entrée de son
     * couloir, où aucun adversaire ne peut être.
     */
    private static function struckSquare(PlayerState $player, Side $side): ?int
    {
        $knight = $player->pawns[GameRules::KNIGHT];

        if ($side === Side::Ahead) {
            return $knight < GameRules::LAST_CIRCUIT ? Board::circuitSquare($player->seat, $knight + 1) : null;
        }

        // Derrière : la case d'avant sur le circuit commun (pour sa case de départ, la
        // dernière du camp précédent).
        $square = Board::circuitSquare($player->seat, $knight);

        return ($square - 1 + GameRules::CIRCUIT_LENGTH) % GameRules::CIRCUIT_LENGTH;
    }

    /**
     * Adversaires qu'on peut repousser sur cette case : pas sur une case protégée,
     * ni protégés par leur Mage. Rangés par place, puis par personnage.
     *
     * @return list<array{PlayerState, int}> [joueur, personnage]
     */
    private static function candidates(GameState $state, PlayerState $player, ?int $square): array
    {
        if ($square === null || Board::isSafeSquare($square)) {
            return [];
        }

        $found = [];

        foreach ($state->players as $other) {
            foreach ($other->seat === $player->seat ? [] : $other->pawnsOnSquare($square) as $pawn) {
                if (!ArcaneShield::covers($other, $pawn)) {
                    $found[] = [$other, $pawn];
                }
            }
        }

        return $found;
    }

    /**
     * Ce que reçoit ce lecteur (règle 35). Le joueur repoussé : tout, sauf les
     * Chevaliers des autres qui ont résisté (leur case reste cachée). Les autres :
     * ni cible ni positions ; la position du Chevalier pour son seul joueur ; leurs
     * propres personnages capturés, s'il y en a.
     *
     * @param array<string, mixed> $truth
     * @return array<string, mixed>
     */
    private static function seenBy(array $truth, int $knightOwnerId, ?int $reader): array
    {
        $isPushed = $truth['target'] !== null && $truth['target']['playerId'] === $reader;

        if ($isPushed) {
            return array_replace($truth, ['resisted' => NightEvents::ownPawns($truth['resisted'], $reader)]);
        }

        $captured = NightEvents::ownPawns($truth['captured'], $reader);
        $isKnightOwner = $reader === $knightOwnerId;

        return array_replace($truth, [
            'target' => null,
            'from' => $isKnightOwner ? $truth['from'] : null,
            'to' => $isKnightOwner ? $truth['to'] : null,
            'targetFrom' => null,
            'targetTo' => null,
            'captured' => $captured === [] ? null : $captured,
            'resisted' => null,
        ]);
    }
}
