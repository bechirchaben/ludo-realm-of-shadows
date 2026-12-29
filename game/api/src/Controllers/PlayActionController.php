<?php

declare(strict_types=1);

namespace Ludo\Controllers;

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
        $player = $this->auth->requireMember($request);

        return $this->json(200, $this->logRefusals(
            'Action refusée',
            $player,
            fn (): array => $this->play->play($player, $request->getJsonBody()),
        ));
    }
}
