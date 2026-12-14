<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\RematchService;
use Ludo\Http\PlayerAuth;

/**
 * POST /api/games/{id}/rematch
 */
final class RematchGameController extends ApiController
{
    public function __construct(
        private readonly PlayerAuth $auth,
        private readonly RematchService $rematches,
    ) {
    }

    public function process(Request $request): Response
    {
        $player = $this->auth->requireMember($request);

        try {
            return $this->json(200, $this->rematches->rematch($player));
        } catch (HttpException $exception) {
            $this->logRefusal('Relance refusée', $exception, $player);

            throw $exception;
        }
    }
}
