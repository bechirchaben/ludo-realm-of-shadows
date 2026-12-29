<?php

// Met la base à jour : php game/api/bin/migrate.php
// Appelé à chaque lancement par framework-docker/docker/php/init.sh.
// Simple relais : le travail est fait par le Migrator du framework, sur le dossier des
// migrations du jeu (même table schema_migrations, donc rien n'est rejoué).

declare(strict_types=1);

require __DIR__ . '/../../../vendor/autoload.php';

use App\Lib\Database\Database;
use App\Lib\Database\Migrator;

try {
    $migrator = new Migrator(Database::fromEnvironment(), dirname(__DIR__) . '/migrations');
    $applied = $migrator->run();
} catch (\Throwable $exception) {
    fwrite(STDERR, 'Échec des migrations : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

foreach ($applied as $file) {
    echo "Migration appliquée : $file", PHP_EOL;
}

echo $applied === [] ? 'La base est déjà à jour.' : 'La base est à jour.', PHP_EOL;
