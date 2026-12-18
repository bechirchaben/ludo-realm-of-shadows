<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Http\ApiError;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameStatus;

/**
 * Faire entrer un joueur dans une partie, nouvelle ou en attente. Sert à créer, à
 * rejoindre et à relancer. À utiliser dans une transaction.
 */
final class GameEntry
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly PlayerRepository $players,
        private readonly ActionRepository $actions,
        private readonly LockedGames $lockedGames,
        private readonly GameView $view,
    ) {
    }

    /**
     * Crée une partie dont ce joueur est l'hôte.
     *
     * @return array<string, mixed> réponse du contrat : token, playerId, game, events
     */
    public function openNew(string $name): array
    {
        $gameId = $this->games->create();
        $entry = $this->players->add($gameId, GameRules::SEAT_ORDER[0], $name);
        $game = $this->games->load($gameId);
        $this->actions->add($gameId, $game->version, [new GameEvent(EventType::Joined, $entry['playerId'])]);

        return $this->answer($entry, $game, 0);
    }

    /**
     * Ajoute ce joueur à une partie en attente, qui doit être verrouillée.
     *
     * @return array<string, mixed> même forme que openNew()
     */
    public function enter(int $gameId, string $name): array
    {
        $state = $this->games->load($gameId)->state;
        $seat = $state->nextFreeSeat();

        if ($state->status !== GameStatus::Waiting || $seat === null) {
            throw ApiError::gameFull();
        }

        if ($this->players->isNameTaken($gameId, $name)) {
            throw ApiError::nameTaken();
        }

        $entry = $this->players->add($gameId, $seat, $name);

        // Relecture : l'état contient maintenant le nouveau joueur.
        $before = $this->games->load($gameId);
        $this->lockedGames->save($before, $before->state, [new GameEvent(EventType::Joined, $entry['playerId'])]);

        return $this->answer($entry, $this->games->load($gameId), $before->version);
    }

    /**
     * @param array{playerId: int, token: string} $entry
     * @return array<string, mixed>
     */
    private function answer(array $entry, GameRecord $game, int $since): array
    {
        return [
            'token' => $entry['token'],
            'playerId' => $entry['playerId'],
            'game' => $this->view->build($game, $entry['playerId'], Clock::nowMs()),
            'events' => $this->actions->findBetween($game->id, $since, $game->version, $entry['playerId']),
        ];
    }
}
