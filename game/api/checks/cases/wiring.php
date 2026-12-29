<?php

// Câblage du serveur : le conteneur du framework fabrique chaque contrôleur des routes,
// n'ouvre la base qu'au premier besoin, une seule fois, et lie le vrai hasard.

declare(strict_types=1);

use App\Lib\Controllers\AbstractController;
use App\Lib\Database\Database;
use App\Lib\Database\Migrator;
use App\Lib\Http\Request;
use App\Lib\Http\Router;
use Ludo\Checks\Checker;
use Ludo\Dice\SecureRandomness;
use Ludo\Rules\Randomness;
use Ludo\Services;

$routeFiles = glob(__DIR__ . '/../../routes/*.json') ?: [];

// Un conteneur comme celui du serveur, mais sur SQLite en mémoire (aucune vraie base
// ouverte) ; $opened compte les connexions.
$container = static function (int &$opened): App\Lib\Container\Container {
    return Services::container(function () use (&$opened): Database {
        $opened++;

        return Database::connect('sqlite::memory:', '', '');
    });
};

return [
    'Chaque route du jeu a un contrôleur que le conteneur sait fabriquer' => function (Checker $check) use (
        $routeFiles,
        $container,
    ): void {
        $opened = 0;
        $services = $container($opened);
        $routes = Router::loadRoutes(...$routeFiles);
        // 7 en dur, voulu : ajouter une route oblige à revoir ce contrôle.
        $check->same(7, count($routes), 'nombre de routes (un contrôleur chacune)');

        foreach ($routes as $route) {
            $class = 'Ludo\\Controllers\\' . $route['controller'];
            $check->true($services->get($class) instanceof $class, "contrôleur $class");
            $check->true(is_subclass_of($class, AbstractController::class), "$class est un contrôleur");
        }

        $check->same(1, $opened, 'une seule connexion pour tous les services');
    },
    'Adresse inconnue : aucune connexion à la base n\'est ouverte' => function (Checker $check) use (
        $routeFiles,
        $container,
    ): void {
        $opened = 0;
        $services = $container($opened);
        $router = new Router(Router::loadRoutes(...$routeFiles), 'Ludo\\Controllers\\', $services->get(...));
        // Request lit $_SERVER : les anciennes valeurs sont remises ensuite (une clé
        // absente au départ est retirée, pas mise à null).
        $saved = array_intersect_key($_SERVER, array_flip(['REQUEST_METHOD', 'REQUEST_URI']));
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/api/inconnue';

        try {
            $check->refused('NOT_FOUND', fn () => $router->dispatch(new Request()));
        } finally {
            unset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);

            foreach ($saved as $key => $value) {
                $_SERVER[$key] = $value;
            }
        }

        $check->same(0, $opened, 'connexions ouvertes');
    },
    'Le hasard des cartes est le vrai hasard (SecureRandomness), partagé' => function (Checker $check) use (
        $container,
    ): void {
        $opened = 0;
        $services = $container($opened);
        $check->true($services->get(Randomness::class) instanceof SecureRandomness, 'classe liée');
        $check->true($services->get(Randomness::class) === $services->get(SecureRandomness::class), 'même objet');
        $check->same(0, $opened, 'le hasard n\'ouvre pas la base');
    },
    'Toutes les migrations du jeu ont un nom accepté par le Migrator du framework' => function (Checker $check): void {
        $files = array_map('basename', glob(__DIR__ . '/../../migrations/*.sql') ?: []);
        $check->true(count($files) >= 10, 'migrations trouvées');

        foreach ($files as $file) {
            $check->same(1, preg_match(Migrator::FILE_PATTERN, $file), "nom de $file");
        }
    },
];
