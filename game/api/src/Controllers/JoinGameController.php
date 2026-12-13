<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\LobbyService;
use Ludo\Http\LobbyInput;

/**
 * POST /api/games/join
 */
final class JoinGameController extends ApiController
{
    public function __construct(private readonly LobbyService $lobby)
    {
    }

    public function process(Request $request): Response
    {
        $input = LobbyInput::codeAndName($request->getJsonBody());

        return $this->json(200, $this->lobby->join($input['code'], $input['name']));
    }
}
