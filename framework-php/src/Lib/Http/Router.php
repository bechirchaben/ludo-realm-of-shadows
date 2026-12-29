<?php

declare(strict_types=1);

namespace App\Lib\Http;

use App\Lib\Controllers\AbstractController;
use App\Lib\Middleware\Middleware;
use App\Lib\Middleware\MiddlewareChain;

/**
 * Trouve la route qui correspond à la requête (adresse et méthode), puis fait
 * travailler son contrôleur.
 *
 * Une route peut avoir une clé facultative « middlewares » : la liste des classes
 * (nom complet, qui implémentent Middleware) à traverser avant son contrôleur,
 * dans l'ordre. Sans cette clé, la route marche comme avant.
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
    private const string MIDDLEWARES_KEY = 'middlewares';

    /**
     * Sans argument : routes de config/routes.json, contrôleurs de App\Controllers,
     * fabriqués avec new sans argument.
     *
     * @param array<int, array<string, mixed>>|null $routes routes de l'application (voir loadRoutes)
     * @param string $controllerNamespace espace de noms ajouté devant le nom du contrôleur
     * @param (\Closure(string): object)|null $controllerFactory crée un contrôleur (et les middlewares d'une
     *        route) à partir du nom de sa classe, pour lui donner ses dépendances. Par défaut : new sans
     *        argument, qui ne convient qu'aux classes sans paramètre obligatoire. Dès qu'un contrôleur ou un
     *        middleware a des dépendances (c'est le cas de l'exemple), passer un conteneur : $container->get(...)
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
     * @return array<int, array<string, mixed>>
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
     * Gardée pour la compatibilité : préférer dispatch(). Route inconnue et mauvaise
     * méthode donnent ici directement une réponse d'erreur JSON (404, 405) ; les
     * autres erreurs sont lancées, à convertir avec ErrorResponder.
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
     * @return array{0: array<string, mixed>, 1: array<string, string>} la route et les paramètres lus dans l'adresse
     * @throws HttpException 404 si aucune route n'a cette adresse, 405 si aucune n'a aussi cette méthode
     */
    private function findRoute(Request $request): array
    {
        $uriFoundFlag = false;

        foreach ($this->routes ?? self::loadRoutes(self::ROUTE_CONFIG_PATH) as $route) {
            self::validateRoute($route);
            $params = $this->matchUri($request->getUri(), $route['uri']);

            if ($params === null) {
                continue;
            }

            $uriFoundFlag = true;

            if ($request->getMethod() === $route['method']) {
                return [$route, $params];
            }
        }

        if ($uriFoundFlag === true) {
            throw new HttpException(405, 'METHOD_NOT_ALLOWED', 'Méthode non autorisée pour cette adresse.');
        }

        throw new HttpException(404, 'NOT_FOUND', 'Adresse inconnue.');
    }

    /**
     * Une route a besoin de trois textes : uri, method et controller ; la clé
     * « middlewares », si elle est là, est une liste de textes.
     *
     * Publique pour que d'autres outils (la commande « routes ») vérifient pareil.
     *
     * @param mixed $route une route lue dans le fichier
     * @throws \LogicException si la route est mal écrite
     */
    public static function validateRoute(mixed $route): void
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

        $middlewares = $route[self::MIDDLEWARES_KEY] ?? [];
        $isListOfTexts = is_array($middlewares) && array_is_list($middlewares)
            && count(array_filter($middlewares, 'is_string')) === count($middlewares);

        if (!$isListOfTexts) {
            throw new \LogicException(
                'Le fichier de routes est mal écrit (« ' . self::MIDDLEWARES_KEY . ' » doit être une liste de textes).'
            );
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

    /**
     * Fait traverser les middlewares de la route (aucun, le plus souvent), puis
     * travailler le contrôleur. Le contrôleur n'est fabriqué que si aucun
     * middleware n'a répondu à sa place.
     *
     * @param array<string, mixed> $route déjà vérifiée par validateRoute
     * @param array<string, string> $params
     */
    private function runController(array $route, array $params, Request $request): Response
    {
        /** @var list<string> $names */
        $names = $route[self::MIDDLEWARES_KEY] ?? [];
        $controller = $this->controllerNamespace . $route['controller'];
        $chain = new MiddlewareChain(array_map(
            fn (string $name): Middleware => $this->instantiate($name, Middleware::class, 'middleware'),
            $names,
        ));

        // Peu importe le contrôleur, il a le même contrat : process(Request) renvoie une Response.
        return $chain->handle(
            $request->withRouteParams($params),
            fn (Request $request): Response => $this->instantiate($controller, AbstractController::class, 'contrôleur')
                ->process($request),
        );
    }

    /**
     * Fabrique $class (par la fabrique, sinon avec new) après avoir vérifié
     * qu'elle existe et qu'elle est bien du type attendu.
     *
     * @template T of object
     * @param class-string<T> $expected AbstractController ou Middleware
     * @param string $label « contrôleur » ou « middleware », pour les messages
     * @return T
     * @throws \LogicException classe introuvable, mauvais type, ou fabrique qui rend autre chose
     */
    private function instantiate(string $class, string $expected, string $label): object
    {
        if (class_exists($class) === false) {
            throw new \LogicException(ucfirst($label) . " introuvable : $class");
        }

        if (is_subclass_of($class, $expected) === false) {
            throw new \LogicException("Le $label $class n'est pas un $expected");
        }

        $object = $this->controllerFactory === null ? new $class() : ($this->controllerFactory)($class);

        if (!$object instanceof $expected) {
            throw new \LogicException("La fabrique n'a pas rendu un $label pour $class");
        }

        return $object;
    }
}
