<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Cards\Deck;

/**
 * Un joueur quitte la partie, que ce soit son tour ou non. Dans la salle
 * d'attente, il disparaît ; ensuite, il reste affiché dans le classement, et ses
 * cartes vont à la défausse.
 */
final class Departure
{
    /**
     * @param GameState $state copie de l'état, modifiée ici
     * @return list<GameEvent> « left », puis « gameOver » ou le début du tour suivant
     */
    public static function apply(GameState $state, int $playerId, int $nowMs, Randomness $random): array
    {
        $player = $state->presentPlayer($playerId)
            ?? throw new \LogicException('Seul un joueur présent peut quitter la partie.');
        $after = [];
        $pendingSteal = $state->turn?->stealChoice;

        if ($state->status === GameStatus::Waiting) {
            unset($state->players[$player->seat]);
        } else {
            $player->left = true;
            // Ses cartes et ses pièges ne serviront plus.
            Deck::discardAll($state, $player);
        }

        if ($state->status === GameStatus::Playing && $player->rank === null) {
            $player->rank = Ranking::last($state);
            $player->pawns = array_fill_keys(array_keys($player->pawns), null);
            $gameOver = Ranking::closeIfDecided($state);

            if ($gameOver !== null) {
                $after = [$gameOver];
            } elseif ($state->turn->seat === $player->seat) {
                $after = TurnCycle::next($state, $nowMs, $random);
            }
        }

        // Une carte volée qui attendait le choix du Voleur (règle 39) : si son tour a
        // pris fin (il part, ou la partie s'arrête), elle va à la défausse, sans bruit,
        // comme les cartes d'un joueur qui part.
        if ($pendingSteal !== null && $state->turn?->stealChoice === null) {
            $state->discard[] = $pendingSteal->card;
        }

        $left = new GameEvent(EventType::Left, $playerId, ['name' => $player->name, 'rank' => $player->rank]);

        return [$left, ...$after];
    }
}
