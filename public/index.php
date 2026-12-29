<?php

// Point d'entrée unique de l'API : relie la requête, les routes et les contrôleurs.

declare(strict_types=1);

// Une erreur PHP va dans le journal du serveur, jamais dans la réponse.
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';

use App\Lib\Database\Database;
use App\Lib\Http\ErrorResponder;
use App\Lib\Http\Request;
use App\Lib\Http\Router;
use Ludo\Services;

try {
    // Le conteneur fabrique le contrôleur de la route trouvée, avec ses dépendances.
    $container = Services::container(Database::fromEnvironment(...));
    $router = new Router(
        Router::loadRoutes(...glob(__DIR__ . '/../game/api/routes/*.json')),
        'Ludo\\Controllers\\',
        $container->get(...),
    );
    $response = $router->dispatch(new Request());
} catch (\Throwable $exception) {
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
