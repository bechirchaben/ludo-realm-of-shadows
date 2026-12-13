<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Http\ApiError;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;

/**
 * Créer une partie, y entrer, la lancer. Elle ne commence jamais toute seule.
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
            $entry = $this->players->add($gameId, GameRules::HOST_SEAT, $name);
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
            $this->saveLocked($before, $before->state, [new GameEvent(EventType::Joined, $entry['playerId'])]);

            return $this->answer($entry, $this->games->load($gameId), $before->version);
        });
    }

    /**
     * Lance la partie, à la demande de l'hôte. Le verrou fait passer un double
     * clic, ou l'arrivée d'un joueur, avant ou après : jamais en même temps.
     */
    public function start(PlayerIdentity $player): void
    {
        $this->db->transaction(function () use ($player): void {
            $this->games->lock($player->gameId);
            $game = $this->games->load($player->gameId) ?? throw ApiError::gameNotFound();
            $state = $game->state;

            // L'ordre de ces contrôles est fixé par le contrat.
            if ($state->players[GameRules::HOST_SEAT]->id !== $player->playerId) {
                throw ApiError::notHost();
            }

            if ($state->status !== GameStatus::Waiting) {
                throw ApiError::gameAlreadyStarted();
            }

            if (count($state->players) < GameRules::MIN_PLAYERS) {
                throw ApiError::notEnoughPlayers();
            }

            $outcome = $this->engine->start($state, Clock::nowMs());
            $this->saveLocked($game, $outcome->state, $outcome->events);
        });
    }

    /**
     * Enregistre le nouvel état et ses événements. La partie doit être verrouillée.
     *
     * @param list<GameEvent> $events
     */
    private function saveLocked(GameRecord $before, GameState $after, array $events): void
    {
        if (!$this->games->save($before, $after)) {
            throw new \LogicException('La partie est verrouillée : sa version ne peut pas changer.');
        }

        $this->actions->add($before->id, $before->version + 1, $events);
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
