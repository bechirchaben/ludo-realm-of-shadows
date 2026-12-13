<?php

// app/src/Lib/Http/Router.php

namespace App\Lib\Http;

use App\Lib\Controllers\AbstractController;

class Router
{
    private const string ROUTE_CONFIG_PATH = __DIR__ . '/../../../config/routes.json';
    private const string CONTROLLER_NAMESPACE = 'App\\Controllers\\';

    /**
     * Sans argument : routes de config/routes.json et controllers de App\Controllers.
     *
     * @param array<int, array<string, string>>|null $routes routes de l'application (voir loadRoutes)
     * @param string $controllerNamespace espace de noms ajouté devant le nom du controller
     * @param (\Closure(string): AbstractController)|null $controllerFactory crée un controller à partir du nom de
     *        sa classe, pour lui donner ses dépendances ; par défaut : new, sans argument
     */
    public function __construct(
        private readonly ?array $routes = null,
        private readonly string $controllerNamespace = self::CONTROLLER_NAMESPACE,
        private readonly ?\Closure $controllerFactory = null,
    ) {
    }

    /**
     * Lit un ou plusieurs fichiers de routes JSON et les met bout à bout.
     *
     * @return array<int, array<string, string>>
     */
    public static function loadRoutes(string ...$paths): array
    {
        $routes = [];

        foreach ($paths as $path) {
            if (file_exists($path) === false) {
                throw new \Exception("Le fichier de config des routes n'a pas été trouvé", 500);
            }

            $fileRoutes = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $routes = array_merge($routes, $fileRoutes);
        }

        return $routes;
    }

    /**
     * Traite la requête ; route inconnue et mauvaise méthode donnent une réponse en texte simple.
     */
    public function main(Request $request): Response
    {
        try {
            [$route, $params] = $this->findRoute($request);
        } catch (HttpException $exception) {
            $response = new Response();
            $response->statusCode = $exception->statusCode;
            $response->content = $exception->statusCode === 405 ? 'invalid method' : 'route not found';
            return $response;
        }

        return $this->runController($route, $params, $request);
    }

    /**
     * Comme main(), mais route inconnue et mauvaise méthode lancent une
     * HttpException, à convertir avec ErrorResponder.
     */
    public function dispatch(Request $request): Response
    {
        [$route, $params] = $this->findRoute($request);

        return $this->runController($route, $params, $request);
    }

    /**
     * @return array{0: array<string, string>, 1: array<string, string>} la route et les paramètres lus dans l'adresse
     */
    private function findRoute(Request $request): array
    {
        $uriFoundFlag = false;

        foreach ($this->routes ?? self::loadRoutes(self::ROUTE_CONFIG_PATH) as $route) {
            $this->validateConfig($route);
            $params = $this->matchUri($request->getUri(), $route['uri']);

            if ($params === null) {
                continue;
            }

            $uriFoundFlag = true;

            if ($this->checkMethod($request, $route['method']) === true) {
                return [$route, $params];
            }
        }

        if ($uriFoundFlag === true) {
            throw new HttpException(405, 'METHOD_NOT_ALLOWED', 'Méthode non autorisée pour cette adresse.');
        }

        throw new HttpException(404, 'NOT_FOUND', 'Adresse inconnue.');
    }

    private function validateConfig(array $route): void
    {
        foreach (['uri', 'method', 'controller'] as $key) {
            if (array_key_exists($key, $route) === false) {
                throw new \Exception('Le fichier de config est mal écrit (clé "' . $key . '" manquante)', 500);
            }
        }
    }

    /**
     * Compare l'adresse reçue au modèle de la route, morceau par morceau.
     * « /items/{id} » et « /items/12 » donnent ['id' => '12'].
     *
     * @return array<string, string>|null null si l'adresse ne correspond pas
     */
    private function matchUri(string $uri, string $pattern): ?array
    {
        $received = explode('/', $uri);
        $expected = explode('/', $pattern);

        if (count($received) !== count($expected)) {
            return null;
        }

        $params = [];

        foreach ($expected as $index => $segment) {
            $isParam = preg_match('/^\{(\w+)\}$/', $segment, $matches) === 1;

            if ($isParam === true && $received[$index] !== '') {
                $params[$matches[1]] = rawurldecode($received[$index]);
            } elseif ($segment !== $received[$index]) {
                return null;
            }
        }

        return $params;
    }

    private function checkMethod(Request $request, string $method): bool
    {
        return $request->getMethod() === $method;
    }

    private function runController(array $route, array $params, Request $request): Response
    {
        // La factory : peu importe le controller, il a le même contrat (process -> Response)
        $controllerInstance = $this->getValidControllerInstance($route['controller']);

        return $controllerInstance->process($request->withRouteParams($params));
    }

    private function getValidControllerInstance(string $routeController): AbstractController
    {
        $controllerName = $this->controllerNamespace . $routeController;

        if (class_exists($controllerName) === false) {
            throw new \Exception('Controller ' . $controllerName . ' not found.', 500);
        }

        if (is_subclass_of($controllerName, AbstractController::class) === false) {
            throw new \Exception('Controller ' . $controllerName . ' must extend ' . AbstractController::class . '.', 500);
        }

        return $this->controllerFactory === null
            ? new $controllerName()
            : ($this->controllerFactory)($controllerName);
    }
}
