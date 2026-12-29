<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

final class HelloController extends AbstractController
{
    // Note sa fabrication : on peut ainsi vérifier qu'un refus l'évite.
    public function __construct(private readonly Trace $trace)
    {
        $this->trace->steps[] = 'contrôleur fabriqué';
    }

    public function process(Request $request): Response
    {
        $this->trace->steps[] = 'contrôleur';
        $response = new Response();
        $response->content = 'bonjour ' . ($request->getRouteParam('name') ?? '?');

        return $response;
    }
}
