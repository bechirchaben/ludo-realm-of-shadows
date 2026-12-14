<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Rules\GameEngine;

/**
 * Quitter une partie : en attente, en cours ou finie.
 */
final class LeaveService
{
    public function __construct(
        private readonly Database $db,
        private readonly GameRepository $games,
        private readonly LockedGames $lockedGames,
        private readonly GameEngine $engine,
    ) {
    }

    public function leave(PlayerIdentity $player): void
    {
        $this->db->transaction(function () use ($player): void {
            // Utile seulement si la partie est supprimée plus bas, mais l'ordre
            // des verrous (l'ancienne partie d'abord) doit toujours être le même.
            $this->games->lockPrevious($player->gameId);
            $game = $this->lockedGames->open($player);
            $outcome = $this->engine->leave($game->state, $player->playerId, Clock::nowMs());

            // C'était le dernier de la salle d'attente : plus personne ne pourra
            // lancer cette partie.
            if ($outcome->state->players === []) {
                $this->games->delete($game->id);

                return;
            }

            $this->lockedGames->save($game, $outcome->state, $outcome->events);
        });
    }
}
