<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use Ludo\Game\LobbyService;
use Ludo\Http\LobbyInput;

/**
 * POST /api/games
 */
final class CreateGameController extends ApiController
{
    public function __construct(private readonly LobbyService $lobby)
    {
    }

    public function process(Request $request): Response
    {
        $name = LobbyInput::name($request->getJsonBody());

        return $this->json(201, $this->lobby->create($name));
    }
}
