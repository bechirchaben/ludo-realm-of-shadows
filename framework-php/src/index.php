<?php

// Point d'entrée de l'exemple : relie la requête, les routes et les contrôleurs.

declare(strict_types=1);

// Une erreur PHP va dans le journal du serveur, jamais dans la réponse.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';

use App\Events\ContactCreated;
use App\Lib\Container\Container;
use App\Lib\Event\EventDispatcher;
use App\Lib\Http\ErrorResponder;
use App\Lib\Http\Request;
use App\Lib\Http\Router;
use App\Lib\Middleware\MiddlewareChain;
use App\Middlewares\AccessLog;

try {
    // Le conteneur fabrique les contrôleurs et les middlewares de route avec leurs
    // dépendances, en lisant leur constructeur.
    $container = new Container();

    // Un écouteur d'exemple : il journalise chaque message de contact créé.
    $container->get(EventDispatcher::class)->listen(
        ContactCreated::class,
        static function (ContactCreated $event): void {
            error_log("Contact créé : {$event->id}");
        },
    );

    // Routes de config/routes.json, contrôleurs de App\Controllers fabriqués par le conteneur.
    $router = new Router(controllerFactory: $container->get(...));

    // Middlewares globaux, autour de toutes les routes, dans l'ordre d'ajout.
    $middlewares = new MiddlewareChain([$container->get(AccessLog::class)]);

    $response = $middlewares->handle(new Request(), $router->dispatch(...));
} catch (\Throwable $exception) {
    // Toutes les erreurs ont le même format JSON ; le détail reste dans le journal.
    $response = (new ErrorResponder())->toResponse($exception);
}

http_response_code($response->statusCode);
header('Content-Type: application/json; charset=utf-8');
if ($response->content === '') {
    // Réponse sans corps (204) : pas de type de contenu à annoncer. Retiré après
    // coup, sinon PHP ajoute « text/html » tout seul.
    header_remove('Content-Type');
}
header('Cache-Control: no-store');
echo $response->content;
