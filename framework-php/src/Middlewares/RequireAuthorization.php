<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Lib\Http\ErrorResponder;
use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Middleware\Middleware;

/**
 * Exemple de middleware de route : refuse la requête (401) si l'en-tête
 * Authorization manque, sans appeler la suite : le contrôleur ne travaille pas.
 *
 * Exemple seulement : une vraie application vérifierait aussi la valeur du jeton.
 */
final class RequireAuthorization implements Middleware
{
    public function __construct(private readonly ErrorResponder $errors)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $headers = array_change_key_case($request->getHeaders(), CASE_LOWER);

        if (trim($headers['authorization'] ?? '') === '') {
            return $this->errors->toResponse(
                new HttpException(401, 'UNAUTHENTICATED', 'En-tête Authorization manquant.')
            );
        }

        return $next($request);
    }
}
