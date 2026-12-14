<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\LeaveService;
use Ludo\Http\PlayerAuth;

/**
 * POST /api/games/{id}/leave
 */
final class LeaveGameController extends ApiController
{
    public function __construct(
        private readonly PlayerAuth $auth,
        private readonly LeaveService $leaving,
    ) {
    }

    public function process(Request $request): Response
    {
        $player = $this->auth->requireMember($request);

        try {
            $this->leaving->leave($player);
        } catch (HttpException $exception) {
            $this->logRefusal('Départ refusé', $exception, $player);

            throw $exception;
        }

        return $this->noContent();
    }
}
