<?php

// Contrôles du framework PHP (sans serveur web ; SQLite en mémoire).
// Depuis la racine du projet, dans Git Bash :
//   MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app" -w /app php:8.3-cli php framework-php/tests/run.php
// Passe PostgreSQL en plus : php:8.3-cli n'a pas pdo_pgsql, il faut une image PHP qui l'a (le
// conteneur PHP du projet, par exemple) et une base jetable, jamais celle d'une application :
//   docker exec -e FRAMEWORK_PG_DSN='pgsql:host=<hôte>;dbname=<base_jetable>' -e FRAMEWORK_PG_USER=<utilisateur> \
//     -e FRAMEWORK_PG_PASSWORD=<mot_de_passe> <conteneur_php> php framework-php/tests/run.php
// Tout s'y passe dans le schéma framework_checks, créé puis supprimé (refus s'il existe déjà).
// Code de sortie 0 si tout est bon, 1 sinon.

declare(strict_types=1);

use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Databases;

// Chargement des classes sans Composer : App\ → src/, FrameworkTests\ → tests/.
spl_autoload_register(static function (string $class): void {
    $roots = ['App\\' => __DIR__ . '/../src/', 'FrameworkTests\\' => __DIR__ . '/'];

    foreach ($roots as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            $file = $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

            if (is_file($file)) {
                require $file;
            }
        }
    }
});

$checker = new Checker();

$groups = ['container', 'middleware', 'events', 'query-builder', 'repository', 'migrator', 'cli'];

// PostgreSQL seulement si une base de test est donnée (jamais celle d'une application).
if (getenv('FRAMEWORK_PG_DSN')) {
    try {
        Databases::openPostgres();
    } catch (\Throwable $exception) {
        fwrite(STDERR, 'Erreur : ' . $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    $groups[] = 'postgres';
} else {
    echo PHP_EOL, 'postgres : ignoré (FRAMEWORK_PG_DSN absent)', PHP_EOL;
}

try {
    foreach ($groups as $group) {
        echo PHP_EOL, $group, PHP_EOL;

        foreach (require __DIR__ . "/cases/$group.php" as $title => $check) {
            $checker->run($title, $check);
        }
    }
} finally {
    Databases::closePostgres();
}

exit($checker->finish());
