<?php

declare(strict_types=1);

namespace Ludo;

use App\Lib\Controllers\AbstractController;
use App\Lib\Database\Database;
use Ludo\Controllers\CreateGameController;
use Ludo\Controllers\GetGameStateController;
use Ludo\Controllers\JoinGameController;
use Ludo\Controllers\PlayActionController;
use Ludo\Controllers\StartGameController;
use Ludo\Database\ConnectionFactory;
use Ludo\Dice\RandomDiceRoller;
use Ludo\Game\ActionRepository;
use Ludo\Game\GameRepository;
use Ludo\Game\GameView;
use Ludo\Game\LobbyService;
use Ludo\Game\PlayerRepository;
use Ludo\Game\PlayService;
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
            new PlayerRepository($db),
            new ActionRepository($db),
            new GameEngine(),
            new GameView(),
        );
    }

    private function play(Database $db): PlayService
    {
        return new PlayService(
            $db,
            new GameRepository($db),
            new ActionRepository($db),
            new GameEngine(),
            new GameView(),
            new RandomDiceRoller(),
        );
    }
}
