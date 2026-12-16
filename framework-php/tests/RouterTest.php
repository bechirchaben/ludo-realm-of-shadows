<?php

declare(strict_types=1);

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;
use App\Lib\Http\Router;

/** Contrôleur de test : renvoie son nom et le paramètre « id » lu dans l'adresse. */
class RouterTestShowController extends AbstractController
{
    public function process(Request $request): Response
    {
        $response = new Response();
        $response->content = static::class . ':' . ($request->getRouteParam('id') ?? '-');
        return $response;
    }
}

class RouterTestUpdateController extends RouterTestShowController
{
}

/** N'hérite pas d'AbstractController : le routeur doit le refuser. */
class RouterTestNotAController
{
}

/**
 * @param array<mixed> $routes
 */
function route(string $method, string $uri, array $routes, ?\Closure $factory = null): Response
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;

    return (new Router($routes, '', $factory))->dispatch(new Request());
}

/**
 * Vérifie que $action lance une exception de la classe attendue (et, pour une HttpException, du bon statut).
 */
function checkThrows(\Closure $action, string $class, ?int $statusCode = null): void
{
    try {
        $action();
    } catch (\Throwable $exception) {
        check($exception instanceof $class, "$class attendue, " . $exception::class . ' reçue');
        if ($statusCode !== null && $exception instanceof HttpException) {
            check($exception->statusCode === $statusCode, "statut attendu : $statusCode");
        }
        return;
    }

    throw new \RuntimeException("$class attendue, aucune exception lancée");
}

const ITEM_ROUTES = [
    ['uri' => '/items/{id}', 'method' => 'GET', 'controller' => 'RouterTestShowController'],
    ['uri' => '/items/{id}', 'method' => 'PUT', 'controller' => 'RouterTestUpdateController'],
];

return [
    'Le paramètre {id} est lu dans l\'adresse et décodé' => function (): void {
        $response = route('GET', '/items/a%20b', ITEM_ROUTES);

        check($response->content === 'RouterTestShowController:a b', 'reçu : ' . $response->content);
    },

    'La chaîne de requête n\'empêche pas la route de correspondre' => function (): void {
        check(route('GET', '/items/12?sort=asc', ITEM_ROUTES)->content === 'RouterTestShowController:12', 'id 12 attendu');
    },

    'La même adresse mène à un contrôleur différent selon la méthode' => function (): void {
        check(route('PUT', '/items/12', ITEM_ROUTES)->content === 'RouterTestUpdateController:12', 'PUT : contrôleur de mise à jour attendu');
    },

    'Une adresse inconnue donne 404' => function (): void {
        checkThrows(fn () => route('GET', '/other/12', ITEM_ROUTES), HttpException::class, 404);
    },

    'Un paramètre vide ne correspond pas : /items/ donne 404' => function (): void {
        checkThrows(fn () => route('GET', '/items/', ITEM_ROUTES), HttpException::class, 404);
    },

    'Une adresse connue avec une autre méthode donne 405' => function (): void {
        checkThrows(fn () => route('DELETE', '/items/12', ITEM_ROUTES), HttpException::class, 405);
    },

    'La fabrique reçoit le nom de la classe et crée le contrôleur' => function (): void {
        $received = null;
        $factory = function (string $class) use (&$received): AbstractController {
            $received = $class;
            return new $class();
        };

        route('GET', '/items/12', ITEM_ROUTES, $factory);

        check($received === 'RouterTestShowController', 'la fabrique doit recevoir RouterTestShowController');
    },

    'Une route sans contrôleur est refusée dès la construction' => function (): void {
        checkThrows(fn () => new Router([['uri' => '/items', 'method' => 'GET']], ''), \LogicException::class);
    },

    'Un contrôleur qui n\'hérite pas d\'AbstractController est refusé' => function (): void {
        $routes = [['uri' => '/items', 'method' => 'GET', 'controller' => 'RouterTestNotAController']];

        checkThrows(fn () => route('GET', '/items', $routes), \LogicException::class);
    },

    'loadRoutes met bout à bout les fichiers de chaque module' => function (): void {
        $first = tempnam(sys_get_temp_dir(), 'routes');
        $second = tempnam(sys_get_temp_dir(), 'routes');
        file_put_contents($first, json_encode([ITEM_ROUTES[0]]));
        file_put_contents($second, json_encode([ITEM_ROUTES[1]]));

        $routes = Router::loadRoutes($first, $second);
        unlink($first);
        unlink($second);

        check($routes === ITEM_ROUTES, 'les routes des deux fichiers, dans l\'ordre, sont attendues');
    },

    'loadRoutes refuse un fichier absent' => function (): void {
        checkThrows(fn () => Router::loadRoutes(__DIR__ . '/absent.json'), \LogicException::class);
    },
];
