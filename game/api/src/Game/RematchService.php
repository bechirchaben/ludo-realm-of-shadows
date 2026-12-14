<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Http\ApiError;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameStatus;

/**
 * Relancer une partie finie : le premier qui le demande crée la nouvelle partie,
 * les suivants y entrent.
 */
final class RematchService
{
    public function __construct(
        private readonly Database $db,
        private readonly GameRepository $games,
        private readonly LockedGames $lockedGames,
        private readonly GameEntry $entry,
    ) {
    }

    /**
     * @return array<string, mixed> même réponse que créer une partie, pour la nouvelle
     */
    public function rematch(PlayerIdentity $player): array
    {
        return $this->db->transaction(function () use ($player): array {
            // Ordre des verrous : l'ancienne partie ici, la nouvelle ensuite.
            $game = $this->lockedGames->open($player);

            if ($game->state->status !== GameStatus::Finished) {
                throw ApiError::gameNotFinished();
            }

            $name = $game->state->presentPlayer($player->playerId)->name;

            if ($game->nextGameId !== null) {
                $this->games->lock($game->nextGameId);

                return $this->entry->enter($game->nextGameId, $name);
            }

            $answer = $this->entry->openNew($name);
            $this->lockedGames->save($game, $game->state, [new GameEvent(EventType::Rematch, $player->playerId)]);
            $this->games->setNextGame($game->id, $answer['game']['id']);

            return $answer;
        });
    }
}
