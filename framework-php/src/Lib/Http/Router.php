<?php

declare(strict_types=1);

namespace App\Lib\Http;

use App\Lib\Controllers\AbstractController;

/**
 * Trouve la route qui correspond à la requête (adresse et méthode), puis fait
 * travailler son contrôleur.
 *
 * Deux sortes d'erreurs :
 * - erreur du client (adresse inconnue, mauvaise méthode) : HttpException 404 ou 405 ;
 * - erreur de configuration (fichier de routes absent ou mal écrit, contrôleur
 *   introuvable) : \RuntimeException ou \LogicException, qu'ErrorResponder
 *   transforme en 500 sans en montrer le détail au client.
 */
class Router
{
    private const string ROUTE_CONFIG_PATH = __DIR__ . '/../../../config/routes.json';
    private const string CONTROLLER_NAMESPACE = 'App\\Controllers\\';
    private const array ROUTE_KEYS = ['uri', 'method', 'controller'];

    /**
     * Sans argument : routes de config/routes.json et contrôleurs de App\Controllers.
     *
     * @param array<int, array<string, string>>|null $routes routes de l'application (voir loadRoutes)
     * @param string $controllerNamespace espace de noms ajouté devant le nom du contrôleur
     * @param (\Closure(string): AbstractController)|null $controllerFactory crée un contrôleur à partir du nom de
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
     * @throws \RuntimeException si un fichier est absent ou illisible
     * @throws \LogicException si un fichier ne contient pas une liste de routes
     * @throws \JsonException si un fichier n'est pas du JSON valide
     */
    public static function loadRoutes(string ...$paths): array
    {
        $routes = [];

        foreach ($paths as $path) {
            $json = is_file($path) ? file_get_contents($path) : false;

            if ($json === false) {
                throw new \RuntimeException("Fichier de routes introuvable ou illisible : $path");
            }

            $fileRoutes = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($fileRoutes) || !array_is_list($fileRoutes)) {
                throw new \LogicException("Le fichier de routes doit contenir une liste de routes : $path");
            }

            $routes = array_merge($routes, $fileRoutes);
        }

        return $routes;
    }

    /**
     * Gardée pour la compatibilité avec le code qui l'appelle déjà : préférer
     * dispatch(), qui fait passer toutes les erreurs par le même endroit.
     *
     * Traite la requête. Route inconnue et mauvaise méthode donnent directement une
     * réponse d'erreur JSON (404, 405), au même format qu'ErrorResponder. Les
     * autres erreurs sont lancées : à attraper et à convertir avec ErrorResponder.
     */
    public function main(Request $request): Response
    {
        try {
            [$route, $params] = $this->findRoute($request);
        } catch (HttpException $exception) {
            return (new ErrorResponder())->toResponse($exception);
        }

        return $this->runController($route, $params, $request);
    }

    /**
     * Comme main(), mais route inconnue et mauvaise méthode lancent aussi une
     * HttpException : toutes les erreurs passent par le même endroit (ErrorResponder).
     */
    public function dispatch(Request $request): Response
    {
        [$route, $params] = $this->findRoute($request);

        return $this->runController($route, $params, $request);
    }

    /**
     * @return array{0: array<string, string>, 1: array<string, string>} la route et les paramètres lus dans l'adresse
     * @throws HttpException 404 si aucune route n'a cette adresse, 405 si aucune n'a aussi cette méthode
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

    /**
     * Une route a exactement besoin de trois textes : uri, method et controller.
     *
     * @param mixed $route une route lue dans le fichier
     * @throws \LogicException si la route est mal écrite
     */
    private function validateConfig(mixed $route): void
    {
        if (!is_array($route)) {
            throw new \LogicException('Le fichier de routes est mal écrit (une route doit être un objet).');
        }

        foreach (self::ROUTE_KEYS as $key) {
            if (!is_string($route[$key] ?? null)) {
                throw new \LogicException(
                    "Le fichier de routes est mal écrit (clé « $key » manquante ou pas un texte)."
                );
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

    /**
     * @param array<string, string> $route
     * @param array<string, string> $params
     */
    private function runController(array $route, array $params, Request $request): Response
    {
        // Peu importe le contrôleur, il a le même contrat : process(Request) renvoie une Response.
        $controllerInstance = $this->getValidControllerInstance($route['controller']);

        return $controllerInstance->process($request->withRouteParams($params));
    }

    /**
     * @throws \LogicException si la classe n'existe pas ou n'est pas un contrôleur
     */
    private function getValidControllerInstance(string $routeController): AbstractController
    {
        $controllerName = $this->controllerNamespace . $routeController;

        if (class_exists($controllerName) === false) {
            throw new \LogicException("Contrôleur introuvable : $controllerName");
        }

        if (is_subclass_of($controllerName, AbstractController::class) === false) {
            throw new \LogicException("Le contrôleur $controllerName doit hériter de " . AbstractController::class);
        }

        return $this->controllerFactory === null
            ? new $controllerName()
            : ($this->controllerFactory)($controllerName);
    }
}
