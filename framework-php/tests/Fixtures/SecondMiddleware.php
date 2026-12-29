<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Middleware\Middleware;

final class SecondMiddleware implements Middleware
{
    public function __construct(private readonly Trace $trace)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $this->trace->steps[] = 'second avant';
        $response = $next($request);
        $this->trace->steps[] = 'second après';

        return $response;
    }
}
