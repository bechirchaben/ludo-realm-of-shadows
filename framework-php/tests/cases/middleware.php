<?php

// Middlewares : chaîne globale, refus sans $next, middlewares de route dans le routeur.

declare(strict_types=1);

use App\Lib\Container\Container;
use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Http\Router;
use App\Lib\Middleware\MiddlewareChain;
use App\Middlewares\RequireAuthorization;
use FrameworkTests\Fixtures\Clock;
use FrameworkTests\Fixtures\DenyMiddleware;
use FrameworkTests\Fixtures\FirstMiddleware;
use FrameworkTests\Fixtures\SecondMiddleware;
use FrameworkTests\Fixtures\Trace;
use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Requests;

const FIXTURES = 'FrameworkTests\\Fixtures\\';

// Traitement final d'essai : note son passage et répond 200.
$last = static function (Trace $trace): \Closure {
    return static function (Request $request) use ($trace): Response {
        $trace->steps[] = 'final';
        return new Response();
    };
};

// Une route /hello/{name} vers HelloController, avec ou sans middlewares.
$route = static function (array $extra = []): array {
    return [['uri' => '/hello/{name}', 'method' => 'GET', 'controller' => 'HelloController'] + $extra];
};

return [
    'Chaîne vide : le traitement final répond seul' => function () use ($last): void {
        $trace = new Trace();
        $response = (new MiddlewareChain())->handle(Requests::make('GET', '/'), $last($trace));
        Checker::same(['final'], $trace->steps, 'étapes');
        Checker::same(200, $response->statusCode, 'statut');
    },
    'Chaîne : ordre d\'ajout, puis retour dans l\'ordre inverse' => function () use ($last): void {
        $trace = new Trace();
        $chain = (new MiddlewareChain([new FirstMiddleware($trace)]))->add(new SecondMiddleware($trace));
        $chain->handle(Requests::make('GET', '/'), $last($trace));
        Checker::same(
            ['premier avant', 'second avant', 'final', 'second après', 'premier après'],
            $trace->steps,
            'étapes',
        );
    },
    'Chaîne : un middleware répond sans appeler $next, la suite ne travaille pas' => function () use ($last): void {
        $trace = new Trace();
        $chain = new MiddlewareChain([
            new FirstMiddleware($trace),
            new DenyMiddleware($trace),
            new SecondMiddleware($trace),
        ]);
        $response = $chain->handle(Requests::make('GET', '/'), $last($trace));
        Checker::same(401, $response->statusCode, 'statut');
        Checker::same(['premier avant', 'refus', 'premier après'], $trace->steps, 'étapes');
    },
    'Chaîne : une exception du traitement final traverse les middlewares' => function (): void {
        $trace = new Trace();
        $chain = new MiddlewareChain([new FirstMiddleware($trace)]);
        Checker::throws(\RuntimeException::class, 'panne', fn () => $chain->handle(
            Requests::make('GET', '/'),
            fn (Request $request): Response => throw new \RuntimeException('panne'),
        ));
        Checker::same(['premier avant'], $trace->steps, 'étapes');
    },
    'Routeur + conteneur en fabrique de contrôleurs ($container->get(...))' => function () use ($route): void {
        $container = new Container();
        $router = new Router($route(), FIXTURES, $container->get(...));
        $response = $router->dispatch(Requests::make('GET', '/hello/ada'));
        Checker::same('bonjour ada', $response->content, 'réponse');
        Checker::same(
            ['contrôleur fabriqué', 'contrôleur'],
            $container->get(Trace::class)->steps,
            'Trace partagé avec le contrôleur',
        );
    },
    'Route sans « middlewares » : comme avant, fabrique de contrôleurs seulement' => function () use ($route): void {
        $trace = new Trace();
        $calls = [];
        // Comme la fabrique du jeu : elle ne sait fabriquer que des contrôleurs.
        $factory = function (string $class) use ($trace, &$calls): AbstractController {
            $calls[] = $class;
            return new $class($trace);
        };
        $response = (new Router($route(), FIXTURES, $factory))->dispatch(Requests::make('GET', '/hello/bob'));
        Checker::same('bonjour bob', $response->content, 'réponse');
        Checker::same([FIXTURES . 'HelloController'], $calls, 'appels de la fabrique');
    },
    'Route avec middlewares : traversés dans l\'ordre, puis le contrôleur' => function () use ($route): void {
        $container = new Container();
        $routes = $route(['middlewares' => [FIXTURES . 'FirstMiddleware', FIXTURES . 'SecondMiddleware']]);
        (new Router($routes, FIXTURES, $container->get(...)))->dispatch(Requests::make('GET', '/hello/ada'));
        Checker::same(
            ['premier avant', 'second avant', 'contrôleur fabriqué', 'contrôleur', 'second après', 'premier après'],
            $container->get(Trace::class)->steps,
            'étapes',
        );
    },
    'Route avec refus : 401, contrôleur jamais fabriqué' => function () use ($route): void {
        $container = new Container();
        $routes = $route(['middlewares' => [FIXTURES . 'DenyMiddleware']]);
        $response = (new Router($routes, FIXTURES, $container->get(...)))->dispatch(Requests::make('GET', '/hello/x'));
        Checker::same(401, $response->statusCode, 'statut');
        Checker::same(['refus'], $container->get(Trace::class)->steps, 'étapes (ni fabrication, ni traitement)');
    },
    'Route : « middlewares » qui n\'est pas une liste de textes' => function () use ($route): void {
        foreach (['un texte', [12], ['a' => FIXTURES . 'DenyMiddleware']] as $wrong) {
            $router = new Router($route(['middlewares' => $wrong]), FIXTURES, (new Container())->get(...));
            Checker::throws(
                \LogicException::class,
                '« middlewares » doit être une liste de textes',
                fn () => $router->dispatch(Requests::make('GET', '/hello/x')),
            );
        }
    },
    'Route : middleware qui n\'implémente pas Middleware' => function () use ($route): void {
        $router = new Router($route(['middlewares' => [Clock::class]]), FIXTURES, (new Container())->get(...));
        Checker::throws(
            \LogicException::class,
            'Le middleware ' . Clock::class . ' n\'est pas un App\Lib\Middleware\Middleware',
            fn () => $router->dispatch(Requests::make('GET', '/hello/x')),
        );
    },
    'Route : middleware introuvable' => function () use ($route): void {
        $router = new Router($route(['middlewares' => [FIXTURES . 'Absent']]), FIXTURES, (new Container())->get(...));
        Checker::throws(
            \LogicException::class,
            'Middleware introuvable : ' . FIXTURES . 'Absent',
            fn () => $router->dispatch(Requests::make('GET', '/hello/x')),
            exact: true,
        );
    },
    'Route : contrôleur introuvable' => function (): void {
        $routes = [['uri' => '/', 'method' => 'GET', 'controller' => 'Absent']];
        Checker::throws(
            \LogicException::class,
            'Contrôleur introuvable : ' . FIXTURES . 'Absent',
            fn () => (new Router($routes, FIXTURES))->dispatch(Requests::make('GET', '/')),
            exact: true,
        );
    },
    'Fabrique qui ne rend pas un middleware : erreur claire' => function () use ($route): void {
        $routes = $route(['middlewares' => [FIXTURES . 'DenyMiddleware']]);
        $router = new Router($routes, FIXTURES, fn (string $class): object => new Clock());
        Checker::throws(
            \LogicException::class,
            'La fabrique n\'a pas rendu un middleware pour ' . FIXTURES . 'DenyMiddleware',
            fn () => $router->dispatch(Requests::make('GET', '/hello/x')),
            exact: true,
        );
    },
    'Fabrique qui ne rend pas un contrôleur : erreur claire' => function () use ($route): void {
        $router = new Router($route(), FIXTURES, fn (string $class): object => new Clock());
        Checker::throws(
            \LogicException::class,
            'La fabrique n\'a pas rendu un contrôleur',
            fn () => $router->dispatch(Requests::make('GET', '/hello/x')),
        );
    },
    'Exemple RequireAuthorization : 401 sans Authorization, suite arrêtée' => function () use ($last): void {
        $trace = new Trace();
        $chain = new MiddlewareChain([(new Container())->get(RequireAuthorization::class)]);
        $response = $chain->handle(Requests::make('DELETE', '/contact'), $last($trace));
        Checker::same(401, $response->statusCode, 'statut');
        Checker::same(true, str_contains($response->content, '"code":"UNAUTHENTICATED"'), 'code d\'erreur');
        Checker::same([], $trace->steps, 'étapes');
    },
    'Exemple RequireAuthorization : avec Authorization, la requête passe' => function () use ($last): void {
        $trace = new Trace();
        $chain = new MiddlewareChain([(new Container())->get(RequireAuthorization::class)]);
        $request = Requests::make('DELETE', '/contact', ['Authorization' => 'Bearer essai']);
        Checker::same(200, $chain->handle($request, $last($trace))->statusCode, 'statut');
        Checker::same(['final'], $trace->steps, 'étapes');
    },
];
