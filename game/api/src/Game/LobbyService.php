<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Http\ApiError;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameStatus;

/**
 * Créer une partie et y entrer. Au 4e joueur, la partie commence.
 */
final class LobbyService
{
    public function __construct(
        private readonly Database $db,
        private readonly GameRepository $games,
        private readonly PlayerRepository $players,
        private readonly ActionRepository $actions,
        private readonly GameEngine $engine,
        private readonly GameView $view,
    ) {
    }

    /**
     * @return array<string, mixed> réponse du contrat : token, playerId, game, events
     */
    public function create(string $name): array
    {
        return $this->db->transaction(function () use ($name): array {
            $gameId = $this->games->create();
            $entry = $this->players->add($gameId, 1, $name);
            $game = $this->games->load($gameId);
            $this->actions->add($gameId, $game->version, [new GameEvent(EventType::Joined, $entry['playerId'])]);

            return $this->answer($entry, $game, 0);
        });
    }

    /**
     * @return array<string, mixed> même forme que create()
     */
    public function join(string $code, string $name): array
    {
        return $this->db->transaction(function () use ($code, $name): array {
            $gameId = $this->games->lockByCode($code) ?? throw ApiError::gameNotFound();
            $state = $this->games->load($gameId)->state;

            if ($state->status !== GameStatus::Waiting) {
                throw ApiError::gameFull();
            }

            if ($this->players->isNameTaken($gameId, $name)) {
                throw ApiError::nameTaken();
            }

            $entry = $this->players->add($gameId, count($state->players) + 1, $name);
            $events = [new GameEvent(EventType::Joined, $entry['playerId'])];

            // Relecture : l'état contient maintenant le nouveau joueur.
            $before = $this->games->load($gameId);
            $after = $before->state;

            if (count($after->players) === GameRules::PLAYERS) {
                $outcome = $this->engine->start($after, Clock::nowMs());
                $after = $outcome->state;
                $events = [...$events, ...$outcome->events];
            }

            if (!$this->games->save($before, $after)) {
                throw new \LogicException('La partie est verrouillée : sa version ne peut pas changer.');
            }

            $this->actions->add($gameId, $before->version + 1, $events);

            return $this->answer($entry, $this->games->load($gameId), $before->version);
        });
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
            'events' => $this->actions->findBetween($game->id, $since, $game->version),
        ];
    }
}
