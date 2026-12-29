<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Middleware\Middleware;

final class FirstMiddleware implements Middleware
{
    public function __construct(private readonly Trace $trace)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $this->trace->steps[] = 'premier avant';
        $response = $next($request);
        $this->trace->steps[] = 'premier après';

        return $response;
    }
}
