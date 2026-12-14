<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\LobbyService;
use Ludo\Http\PlayerAuth;

/**
 * POST /api/games/{id}/start
 */
final class StartGameController extends ApiController
{
    public function __construct(
        private readonly PlayerAuth $auth,
        private readonly LobbyService $lobby,
    ) {
    }

    public function process(Request $request): Response
    {
        $player = $this->auth->requireMember($request);

        try {
            $this->lobby->start($player);
        } catch (HttpException $exception) {
            $this->logRefusal('Lancement refusé', $exception, $player);

            throw $exception;
        }

        // Sans contenu : le navigateur redemande ensuite l'état.
        return $this->noContent();
    }
}
