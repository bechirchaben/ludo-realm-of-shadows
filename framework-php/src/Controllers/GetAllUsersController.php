<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class GetAllUsersController extends AbstractController
{
    public function process(Request $request): Response
    {
        // Exemple : pas encore de vraie liste, une liste vide au format JSON.
        $response = new Response();
        $response->statusCode = 200;
        $response->content = json_encode(['users' => []], JSON_THROW_ON_ERROR);
        return $response;
    }
}
