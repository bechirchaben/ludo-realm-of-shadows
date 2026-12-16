<?php

declare(strict_types=1);

namespace App\Lib\Http;

use App\Lib\Controllers\AbstractController;

/**
 * Associe une adresse et une méthode HTTP à un contrôleur.
 *
 * Une route est un tableau { "uri": "/items/{id}", "method": "GET", "controller": "GetItemController" }.
 * Les segments entre accolades sont des paramètres, lus avec Request::getRouteParam().
 */
class Router
{
    /** @var list<array{uri: string, method: string, controller: string}> */
    private readonly array $routes;

    /**
     * @param array<mixed> $routes routes de l'application (voir loadRoutes) ; vérifiées dès ici
     * @param string $controllerNamespace espace de noms ajouté devant le nom du contrôleur
     * @param (\Closure(class-string<AbstractController>): AbstractController)|null $controllerFactory crée
     *        un contrôleur à partir du nom de sa classe, pour lui donner ses dépendances ; par défaut : new, sans argument
     */
    public function __construct(
        array $routes,
        private readonly string $controllerNamespace,
        private readonly ?\Closure $controllerFactory = null,
    ) {
        $this->routes = array_map($this->validateRoute(...), array_values($routes));
    }

    /**
     * Lit un ou plusieurs fichiers de routes JSON (un par module, par exemple) et les met bout à bout.
     *
     * @return list<mixed>
     */
    public static function loadRoutes(string ...$paths): array
    {
        $routes = [];

        foreach ($paths as $path) {
            $json = is_file($path) ? file_get_contents($path) : false;
            if ($json === false) {
                throw new \LogicException("Fichier de routes introuvable : $path");
            }

            $fileRoutes = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($fileRoutes) || !array_is_list($fileRoutes)) {
                throw new \LogicException("Le fichier de routes doit contenir une liste : $path");
            }

            $routes = array_merge($routes, $fileRoutes);
        }

        return $routes;
    }

    /**
     * Trouve la route de la requête et lance son contrôleur.
     *
     * @throws HttpException 404 si l'adresse est inconnue, 405 si elle existe pour une autre méthode
     */
    public function dispatch(Request $request): Response
    {
        [$route, $params] = $this->findRoute($request);

        $controller = $this->createController($route['controller']);

        return $controller->process($request->withRouteParams($params));
    }

    /**
     * @return array{0: array{uri: string, method: string, controller: string}, 1: array<string, string>}
     *         la route et les paramètres lus dans l'adresse
     */
    private function findRoute(Request $request): array
    {
        $uriFound = false;

        foreach ($this->routes as $route) {
            $params = $this->matchUri($request->getUri(), $route['uri']);

            if ($params === null) {
                continue;
            }

            $uriFound = true;

            if ($request->getMethod() === $route['method']) {
                return [$route, $params];
            }
        }

        if ($uriFound) {
            throw new HttpException(405, 'METHOD_NOT_ALLOWED', 'Méthode non autorisée pour cette adresse.');
        }

        throw new HttpException(404, 'NOT_FOUND', 'Adresse inconnue.');
    }

    /**
     * @return array{uri: string, method: string, controller: string}
     */
    private function validateRoute(mixed $route): array
    {
        foreach (['uri', 'method', 'controller'] as $key) {
            if (!is_array($route) || !is_string($route[$key] ?? null)) {
                throw new \LogicException("Route mal écrite : la clé « $key » manque ou n'est pas un texte.");
            }
        }

        return ['uri' => $route['uri'], 'method' => $route['method'], 'controller' => $route['controller']];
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

            if ($isParam && $received[$index] !== '') {
                $params[$matches[1]] = rawurldecode($received[$index]);
            } elseif ($segment !== $received[$index]) {
                return null;
            }
        }

        return $params;
    }

    private function createController(string $name): AbstractController
    {
        $class = $this->controllerNamespace . $name;

        if (!class_exists($class)) {
            throw new \LogicException("Contrôleur introuvable : $class");
        }

        if (!is_subclass_of($class, AbstractController::class)) {
            throw new \LogicException("Le contrôleur $class doit hériter de " . AbstractController::class . '.');
        }

        return $this->controllerFactory === null
            ? new $class()
            : ($this->controllerFactory)($class);
    }
}
