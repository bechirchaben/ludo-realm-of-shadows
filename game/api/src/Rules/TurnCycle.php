<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Cards\Deck;
use Ludo\Rules\Cards\DoubleSprint;

/**
 * Le passage d'un tour à l'autre : qui a la main ensuite, et la pioche
 * automatique au début de chaque tour (règle 17).
 */
final class TurnCycle
{
    /**
     * Premier tour de la partie : l'hôte a la main.
     *
     * @return list<GameEvent> la pioche du début de son tour
     */
    public static function first(GameState $state, int $nowMs, Randomness $random): array
    {
        $state->turn = new Turn($state->host()->seat, $nowMs + GameRules::TURN_DURATION_MS);

        return self::drawForTurn($state, $random);
    }

    /**
     * Le tour s'arrête. Après un Sprint double, le même joueur rejoue ; sinon la
     * main passe au suivant (une place vide ou un joueur classé est sauté). Le
     * nouveau tour a un minuteur neuf et commence par la pioche.
     *
     * @return list<GameEvent> « bonusTurn » s'il y a lieu, puis la pioche
     */
    public static function next(GameState $state, int $nowMs, Randomness $random): array
    {
        $bonusTurn = DoubleSprint::startBonusTurn($state, $nowMs);

        if ($bonusTurn === null) {
            $seat = $state->turn->seat;

            do {
                $seat = $seat % GameRules::MAX_PLAYERS + 1;
                $player = $state->players[$seat] ?? null;
            } while ($player === null || $player->rank !== null);

            $state->turn = new Turn($seat, $nowMs + GameRules::TURN_DURATION_MS);
        }

        $events = $bonusTurn === null ? [] : [$bonusTurn];

        return [...$events, ...self::drawForTurn($state, $random)];
    }

    /**
     * @return list<GameEvent>
     */
    private static function drawForTurn(GameState $state, Randomness $random): array
    {
        return Deck::draw($state, $state->activePlayer(), GameRules::TURN_DRAW, Deck::TURN, $random);
    }
}
