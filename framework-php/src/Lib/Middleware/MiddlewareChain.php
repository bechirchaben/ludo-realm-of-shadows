<?php

declare(strict_types=1);

namespace App\Lib\Middleware;

use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * Enchaîne des middlewares autour d'un traitement final (le routeur, ou un
 * contrôleur), dans l'ordre d'ajout : le premier ajouté voit la requête en
 * premier et la réponse en dernier, comme des poupées russes.
 *
 * Avec A puis B : A avant → B avant → traitement final → B après → A après.
 */
final class MiddlewareChain
{
    /** @var list<Middleware> */
    private array $middlewares = [];

    /**
     * @param list<Middleware> $middlewares
     */
    public function __construct(array $middlewares = [])
    {
        foreach ($middlewares as $middleware) {
            $this->add($middleware);
        }
    }

    public function add(Middleware $middleware): self
    {
        $this->middlewares[] = $middleware;

        return $this;
    }

    /**
     * Fait passer la requête dans chaque middleware, puis dans $last.
     *
     * @param callable(Request): Response $last le traitement final
     */
    public function handle(Request $request, callable $last): Response
    {
        return $this->runFrom(0, $request, $last);
    }

    /**
     * Lance le middleware n° $index ; son $next lance le suivant. Après le
     * dernier, c'est le traitement final.
     *
     * @param callable(Request): Response $last
     */
    private function runFrom(int $index, Request $request, callable $last): Response
    {
        $middleware = $this->middlewares[$index] ?? null;

        if ($middleware === null) {
            return $last($request);
        }

        return $middleware->process(
            $request,
            fn (Request $next): Response => $this->runFrom($index + 1, $next, $last),
        );
    }
}
