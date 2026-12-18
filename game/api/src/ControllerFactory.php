<?php

declare(strict_types=1);

namespace Ludo;

use App\Lib\Controllers\AbstractController;
use App\Lib\Database\Database;
use Ludo\Controllers\CreateGameController;
use Ludo\Controllers\GetGameStateController;
use Ludo\Controllers\JoinGameController;
use Ludo\Controllers\LeaveGameController;
use Ludo\Controllers\PlayActionController;
use Ludo\Controllers\RematchGameController;
use Ludo\Controllers\StartGameController;
use Ludo\Database\ConnectionFactory;
use Ludo\Dice\RandomDiceRoller;
use Ludo\Dice\SecureRandomness;
use Ludo\Game\ActionRepository;
use Ludo\Game\GameEntry;
use Ludo\Game\GameRepository;
use Ludo\Game\GameView;
use Ludo\Game\LeaveService;
use Ludo\Game\LobbyService;
use Ludo\Game\LockedGames;
use Ludo\Game\PlayerRepository;
use Ludo\Game\PlayService;
use Ludo\Game\RematchService;
use Ludo\Http\PlayerAuth;
use Ludo\Rules\GameEngine;

/**
 * Crée chaque contrôleur avec ce dont il a besoin. C'est le seul endroit où les
 * classes du serveur sont reliées entre elles.
 *
 * Le routeur l'appelle une fois la route trouvée : une adresse inconnue n'ouvre
 * donc aucune connexion à la base.
 */
final class ControllerFactory
{
    public function create(string $class): AbstractController
    {
        $db = ConnectionFactory::fromEnvironment();

        return match ($class) {
            CreateGameController::class => new CreateGameController($this->lobby($db)),
            JoinGameController::class => new JoinGameController($this->lobby($db)),
            StartGameController::class => new StartGameController($this->auth($db), $this->lobby($db)),
            GetGameStateController::class => new GetGameStateController($this->auth($db), $this->play($db)),
            PlayActionController::class => new PlayActionController($this->auth($db), $this->play($db)),
            LeaveGameController::class => new LeaveGameController($this->auth($db), $this->leaving($db)),
            RematchGameController::class => new RematchGameController($this->auth($db), $this->rematches($db)),
            default => throw new \LogicException("Contrôleur à ajouter dans ControllerFactory : $class"),
        };
    }

    private function auth(Database $db): PlayerAuth
    {
        return new PlayerAuth(new PlayerRepository($db));
    }

    private function lobby(Database $db): LobbyService
    {
        return new LobbyService(
            $db,
            new GameRepository($db),
            $this->lockedGames($db),
            $this->entry($db),
            $this->engine(),
        );
    }

    private function leaving(Database $db): LeaveService
    {
        return new LeaveService($db, new GameRepository($db), $this->lockedGames($db), $this->engine());
    }

    private function rematches(Database $db): RematchService
    {
        return new RematchService($db, new GameRepository($db), $this->lockedGames($db), $this->entry($db));
    }

    private function lockedGames(Database $db): LockedGames
    {
        return new LockedGames(new GameRepository($db), new ActionRepository($db));
    }

    private function entry(Database $db): GameEntry
    {
        return new GameEntry(
            new GameRepository($db),
            new PlayerRepository($db),
            new ActionRepository($db),
            $this->lockedGames($db),
            new GameView(),
        );
    }

    private function play(Database $db): PlayService
    {
        return new PlayService(
            $db,
            new GameRepository($db),
            new ActionRepository($db),
            $this->engine(),
            new GameView(),
            new RandomDiceRoller(),
        );
    }

    /**
     * L'arbitre, avec le vrai hasard pour les cartes.
     */
    private function engine(): GameEngine
    {
        return new GameEngine(new SecureRandomness());
    }
}
