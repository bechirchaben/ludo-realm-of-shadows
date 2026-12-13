<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\PlayService;
use Ludo\Http\PlayerAuth;

/**
 * POST /api/games/{id}/actions
 */
final class PlayActionController extends ApiController
{
    public function __construct(
        private readonly PlayerAuth $auth,
        private readonly PlayService $play,
    ) {
    }

    public function process(Request $request): Response
    {
        $player = null;

        try {
            $player = $this->auth->requireMember($request);

            return $this->json(200, $this->play->play($player, $request->getJsonBody()));
        } catch (HttpException $exception) {
            // Toute action refusée laisse une trace, sans le jeton ni le corps reçu.
            error_log(sprintf(
                'Action refusée : %s (partie %s, joueur %s)',
                $exception->errorCode,
                $player?->gameId ?? 'inconnue',
                $player?->playerId ?? 'inconnu',
            ));

            throw $exception;
        }
    }
}
