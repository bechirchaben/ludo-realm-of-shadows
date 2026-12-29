<?php

// Contrôles du framework PHP (sans serveur web ni base de données).
// Depuis la racine du projet, dans Git Bash :
//   MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app" -w /app php:8.3-cli php framework-php/tests/run.php
// Code de sortie 0 si tout est bon, 1 sinon.

declare(strict_types=1);

use FrameworkTests\Support\Checker;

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

foreach (['container', 'middleware', 'events'] as $group) {
    echo PHP_EOL, $group, PHP_EOL;

    foreach (require __DIR__ . "/cases/$group.php" as $title => $check) {
        $checker->run($title, $check);
    }
}

exit($checker->finish());
