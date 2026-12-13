<?php

// Chargement des classes pour les vérifications. Fait à la main : run.php
// fonctionne ainsi avec PHP seul, sans Composer ni base.

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $directories = [
        'Ludo\\Checks\\' => __DIR__ . '/',
        'Ludo\\' => __DIR__ . '/../../src/',
        'App\\' => __DIR__ . '/../../../../framework-php/src/',
    ];

    foreach ($directories as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            $path = $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

            if (is_file($path)) {
                require $path;
            }

            return;
        }
    }
});

// Un simple avertissement PHP doit aussi faire échouer la vérification.
set_error_handler(function (int $level, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $level, $file, $line);
});
