<?php

declare(strict_types=1);

namespace Ludo\Rules\Traps;

use Ludo\Rules\Board;
use Ludo\Rules\Cards\Card;
use Ludo\Rules\Cards\Deck;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;

/**
 * Poser un piège (règle 25) : sur une case du circuit commun non protégée, où il n'y
 * a aucun personnage et pas déjà un piège de ce joueur. La nuit (règle 34), seuls ses
 * propres personnages comptent : un adversaire caché peut être sur la case.
 *
 * Les pièges des AUTRES joueurs sont secrets (règle 26) : les cases proposées ne
 * tiennent jamais compte d'eux. Seule une demande sur leur case est refusée, et
 * c'est le dernier contrôle : le joueur ne l'apprend que s'il a choisi une case
 * par ailleurs permise (Florian l'accepte).
 */
final class TrapPlacement
{
    /** Message de la règle 25, le seul qui parle du piège d'un autre joueur. */
    public const string HIDDEN_TRAP = 'Un piège est déjà caché sur cette case.';

    /**
     * Cases où ce joueur peut poser un piège d'après ce qu'il sait (turn.cards),
     * rangées par numéro.
     *
     * @return list<int>
     */
    public static function squares(GameState $state, PlayerState $player): array
    {
        $squares = [];

        for ($square = 0; $square < GameRules::CIRCUIT_LENGTH; $square++) {
            if (self::visibleRefusal($state, $player, $square) === null) {
                $squares[] = $square;
            }
        }

        return $squares;
    }

    /**
     * Raison du refus, ou null si le piège peut être posé sur cette case.
     */
    public static function refusal(GameState $state, PlayerState $player, ?int $square): ?string
    {
        $visible = self::visibleRefusal($state, $player, $square);

        if ($visible !== null) {
            return $visible;
        }

        return $state->trapAt($square) !== null ? self::HIDDEN_TRAP : null;
    }

    /**
     * Pose le piège : la carte quitte la main pour le plateau (ni défausse, ni
     * paquet). La sorte et la case ne sont montrées qu'au poseur (règle 26).
     *
     * @param GameState $state copie de l'état, modifiée ici
     * @return GameEvent « trapSet »
     */
    public static function set(GameState $state, PlayerState $player, Card $card, int $square): GameEvent
    {
        Deck::take($player, $card);
        $state->traps[] = new Trap($player->id, $card, $square);

        return new GameEvent(
            EventType::TrapSet,
            $player->id,
            [],
            ['card' => $card->value, 'square' => $square],
            [$player->id],
        );
    }

    /**
     * Les refus que le joueur peut prévoir lui-même : case inconnue, protégée,
     * occupée par un personnage qu'il voit (la nuit, seulement les siens), ou déjà
     * piégée par lui.
     */
    private static function visibleRefusal(GameState $state, PlayerState $player, ?int $square): ?string
    {
        if ($square === null || $square < 0 || $square >= GameRules::CIRCUIT_LENGTH) {
            return sprintf(
                "Cette case n'existe pas : choisissez une case du circuit (0 à %d).",
                GameRules::CIRCUIT_LENGTH - 1,
            );
        }

        if (Board::isSafeSquare($square)) {
            return 'Un piège ne se pose pas sur une case protégée (départ ou étoile).';
        }

        foreach ($state->isNight() ? [$player] : $state->players as $other) {
            if ($other->pawnsOnSquare($square) !== []) {
                return $state->isNight()
                    ? 'Un piège ne se pose pas sur une case où se trouve un de vos personnages.'
                    : 'Un piège se pose sur une case vide : un personnage est sur cette case.';
            }
        }

        foreach ($state->traps as $trap) {
            if ($trap->square === $square && $trap->ownerId === $player->id) {
                return 'Vous avez déjà un piège sur cette case.';
            }
        }

        return null;
    }
}
