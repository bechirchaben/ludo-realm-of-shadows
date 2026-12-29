<?php

declare(strict_types=1);

namespace App\Lib\Middleware;

use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * Une étape autour du traitement d'une requête : elle peut agir avant
 * (vérifier, refuser), passer la main avec $next($request), puis agir après
 * (mesurer, journaliser). Si elle n'appelle pas $next, c'est elle qui répond :
 * la suite (les autres middlewares, le contrôleur) ne travaille pas.
 */
interface Middleware
{
    /**
     * @param callable(Request): Response $next la suite de la chaîne
     */
    public function process(Request $request, callable $next): Response;
}
