<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\PlayService;
use Ludo\Http\ApiError;
use Ludo\Http\PlayerAuth;

/**
 * GET /api/games/{id}/state?since={version}
 */
final class GetGameStateController extends ApiController
{
    /** Entier positif de 18 chiffres au plus (il tient toujours dans un entier PHP). */
    private const string VERSION_PATTERN = '/^[0-9]{1,18}$/D';

    public function __construct(
        private readonly PlayerAuth $auth,
        private readonly PlayService $play,
    ) {
    }

    public function process(Request $request): Response
    {
        $player = $this->auth->requireMember($request);
        $since = $request->getQueryParam('since');

        if ($since !== null && preg_match(self::VERSION_PATTERN, $since) !== 1) {
            throw ApiError::invalidRequest(['since']);
        }

        return $this->json(200, $this->play->state($player, $since === null ? null : (int) $since));
    }
}
