<?php

// Vérifie l'API de bout en bout, avec la vraie base et le vrai dé.
// La stack Docker doit être lancée ; depuis la racine du projet :
//   docker compose --env-file .env -f framework-docker/compose.yaml exec php php game/api/checks/http.php
// Les parties d'essai sont supprimées à la fin. Durée : plusieurs minutes, car trois
// parties complètes sont jouées, une demande après l'autre.

declare(strict_types=1);

require __DIR__ . '/support/bootstrap.php';

use Ludo\Checks\ApiClient;
use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;
use Ludo\Database\ConnectionFactory;

$checker = new Checker();
$world = new HttpWorld(
    // « nginx » est le nom du serveur web dans le réseau Docker.
    new ApiClient(getenv('API_URL') ?: 'http://nginx/api'),
    ConnectionFactory::fromEnvironment(),
    $checker,
);

try {
    $groups = [
        'lobby', 'start', 'state', 'actions', 'arrival', 'traits', 'leave-waiting', 'leave-playing', 'rematch',
        'powers', 'cards', 'traps', 'night', 'steal-choice', 'concurrency', 'start-concurrency', 'leave-concurrency', 'rematch-concurrency', 'full-game',
    ];

    // Un nom de groupe en argument ne lance que celui-là : php http.php cards
    $groups = isset($argv[1]) ? array_values(array_intersect($groups, [$argv[1]])) : $groups;

    foreach ($groups as $group) {
        echo PHP_EOL, $group, PHP_EOL;

        foreach (require __DIR__ . "/http/$group.php" as $title => $case) {
            $checker->run($title, fn () => $case($world, $checker));
        }
    }
} finally {
    $world->cleanUp();
}

exit($checker->finish());
