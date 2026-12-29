<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Middleware\Middleware;

// Répond tout seul (401) sans appeler $next : la suite ne doit pas travailler.
final class DenyMiddleware implements Middleware
{
    public function __construct(private readonly Trace $trace)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $this->trace->steps[] = 'refus';
        $response = new Response();
        $response->statusCode = 401;

        return $response;
    }
}
