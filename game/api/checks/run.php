<?php

// Vérifie les règles du jeu (ce programme n'utilise ni le serveur web ni PostgreSQL ; le groupe
// wiring utilise SQLite en mémoire, extension pdo_sqlite).
// Stack Docker lancée, depuis la racine du projet :
//   docker compose --env-file .env -f framework-docker/compose.yaml exec php php game/api/checks/run.php
// Code de sortie 0 si tout est bon, 1 sinon.

declare(strict_types=1);

require __DIR__ . '/support/bootstrap.php';

use Ludo\Checks\Checker;

$checker = new Checker();

$groups = [
    'turns', 'player-count', 'moves', 'arrival', 'captures', 'endings', 'inputs', 'inputs-cards', 'departures',
    'trot', 'armor', 'blockade', 'blockade-limits', 'extra-roll', 'trait-combos',
    'powers-turn', 'powers-jump', 'powers-bash', 'powers-swap', 'powers-arcane',
    'cards-deck', 'cards-play', 'cards-dice', 'cards-sprint', 'cards-push', 'cards-steal',
    'traps-set', 'traps-trigger', 'traps-turns', 'powers-cooldown', 'steal-choice',
    'night-clock', 'night-moves', 'night-powers', 'night-view',
    'simulation', 'legacy-simulation', 'departure-simulation', 'power-simulation', 'card-simulation',
    'wiring',
];

// Des noms de groupes en arguments ne lancent que ceux-là : php run.php traps-set traps-turns
$groups = count($argv) > 1 ? array_values(array_intersect($groups, array_slice($argv, 1))) : $groups;

foreach ($groups as $group) {
    echo PHP_EOL, $group, PHP_EOL;

    foreach (require __DIR__ . "/cases/$group.php" as $title => $case) {
        $checker->run($title, $case);
    }
}

exit($checker->finish());
