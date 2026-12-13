<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Response;

/**
 * Base des contrôleurs du jeu : répondre en JSON.
 */
abstract class ApiController extends AbstractController
{
    /**
     * @param array<string, mixed> $data
     */
    protected function json(int $statusCode, array $data): Response
    {
        $response = new Response();
        $response->statusCode = $statusCode;
        $response->content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $response;
    }
}
