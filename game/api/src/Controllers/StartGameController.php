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
            // Un lancement refusé laisse une trace, comme toute action refusée.
            error_log(sprintf(
                'Lancement refusé : %s (partie %d, joueur %d)',
                $exception->errorCode,
                $player->gameId,
                $player->playerId,
            ));

            throw $exception;
        }

        // 204 : réussi, sans contenu. Le navigateur redemande ensuite l'état.
        $response = new Response();
        $response->statusCode = 204;

        return $response;
    }
}
