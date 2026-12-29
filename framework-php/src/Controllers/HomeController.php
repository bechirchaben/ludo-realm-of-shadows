<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class HomeController extends AbstractController
{
    public function process(Request $request): Response
    {
        $response = new Response();
        $response->statusCode = 200;
        $response->content = json_encode(['message' => 'success'], JSON_THROW_ON_ERROR);
        return $response;
    }
}
