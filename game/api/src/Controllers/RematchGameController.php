<?php

declare(strict_types=1);

namespace Ludo\Controllers;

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

        return $this->json(200, $this->logRefusals(
            'Relance refusée',
            $player,
            fn (): array => $this->rematches->rematch($player),
        ));
    }
}
