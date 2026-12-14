<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Http\ApiError;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameStatus;

/**
 * Créer une partie, y entrer, la lancer. Elle ne commence jamais toute seule.
 */
final class LobbyService
{
    public function __construct(
        private readonly Database $db,
        private readonly GameRepository $games,
        private readonly LockedGames $lockedGames,
        private readonly GameEntry $entry,
        private readonly GameEngine $engine,
    ) {
    }

    /**
     * @return array<string, mixed> réponse du contrat : token, playerId, game, events
     */
    public function create(string $name): array
    {
        return $this->db->transaction(fn (): array => $this->entry->openNew($name));
    }

    /**
     * @return array<string, mixed> même forme que create()
     */
    public function join(string $code, string $name): array
    {
        return $this->db->transaction(function () use ($code, $name): array {
            $gameId = $this->games->lockByCode($code) ?? throw ApiError::gameNotFound();

            return $this->entry->enter($gameId, $name);
        });
    }

    /**
     * Lance la partie, à la demande de l'hôte. Le verrou fait passer un double
     * clic, ou l'arrivée d'un joueur, avant ou après : jamais en même temps.
     */
    public function start(PlayerIdentity $player): void
    {
        $this->db->transaction(function () use ($player): void {
            $game = $this->lockedGames->open($player);
            $state = $game->state;

            // L'ordre de ces contrôles est fixé par le contrat.
            if ($state->host()?->id !== $player->playerId) {
                throw ApiError::notHost();
            }

            if ($state->status !== GameStatus::Waiting) {
                throw ApiError::gameAlreadyStarted();
            }

            if (count($state->players) < GameRules::MIN_PLAYERS) {
                throw ApiError::notEnoughPlayers();
            }

            $outcome = $this->engine->start($state, Clock::nowMs());
            $this->lockedGames->save($game, $outcome->state, $outcome->events);
        });
    }
}
