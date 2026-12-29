<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Middleware\Middleware;

/**
 * Exemple de middleware global : écrit une ligne dans le journal du serveur
 * pour chaque requête, avec le code de la réponse et la durée.
 * « GET /contact → 200 (3 ms) ». Le contenu de la requête n'est jamais écrit.
 */
final class AccessLog implements Middleware
{
    public function process(Request $request, callable $next): Response
    {
        $start = hrtime(true);

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            // Erreur lancée plus loin (404, 500…) : elle est notée aussi, puis elle
            // continue sa route jusqu'au point d'entrée, qui en fait la réponse.
            $this->write($request, $exception instanceof HttpException ? $exception->statusCode : 500, $start);
            throw $exception;
        }

        $this->write($request, $response->statusCode, $start);

        return $response;
    }

    private function write(Request $request, int $statusCode, int|float $start): void
    {
        error_log(sprintf(
            'Accès : %s %s → %d (%d ms)',
            $request->getMethod(),
            $request->getUri(),
            $statusCode,
            intdiv((int) (hrtime(true) - $start), 1_000_000),
        ));
    }
}
