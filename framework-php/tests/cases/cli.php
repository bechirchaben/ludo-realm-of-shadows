<?php

// Console : vrais lancements de bin/console (codes de sortie, sorties standard et d'erreur).

declare(strict_types=1);

use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Process;
use FrameworkTests\Support\TempDir;

$routesFile = __DIR__ . '/../../config/routes.json';

// Base SQLite dans un fichier : jamais la base d'une application (DB_DSN passe avant DB_HOST…).
$sqliteEnv = static fn (string $directory): array => [
    'DB_DSN' => "sqlite:$directory/base.sqlite",
    'DB_HOST' => '',
    'DB_NAME' => '',
];

return [
    'help : liste les commandes, code 0' => function (): void {
        $result = Process::console(['help']);
        Checker::same(0, $result['code'], 'code');
        foreach (['migrate <dossier>', 'make:migration <description> <dossier>', 'routes <fichier.json>...'] as $line) {
            Checker::same(true, str_contains($result['out'], $line), "aide : $line");
        }
    },
    'Commande inconnue : message sur STDERR, code 1' => function (): void {
        $result = Process::console(['nimporte']);
        Checker::same(1, $result['code'], 'code');
        Checker::same('', $result['out'], 'sortie standard');
        Checker::same(true, str_contains($result['err'], 'Commande inconnue : nimporte'), 'message');
    },
    'routes : méthode, adresse, contrôleur et middlewares' => function () use ($routesFile): void {
        $result = Process::console(['routes', $routesFile]);
        Checker::same(0, $result['code'], 'code');
        $line = 'DELETE   /contact  DeleteContactController   App\Middlewares\RequireAuthorization';
        Checker::same(true, str_contains($result['out'], $line), 'ligne avec middleware');
        Checker::same(true, str_contains($result['out'], '6 route(s).'), 'total');
    },
    'routes : fichier absent, code 1' => function (): void {
        $result = Process::console(['routes', '/absent.json']);
        Checker::same(1, $result['code'], 'code');
        Checker::same(true, str_contains($result['err'], 'Fichier de routes introuvable'), 'message');
    },
    'make:migration : fichier daté créé ; description refusée ; arguments manquants' => function (): void {
        $directory = TempDir::create();

        try {
            $result = Process::console(['make:migration', 'add_notes', $directory]);
            Checker::same(0, $result['code'], 'code');
            $files = array_map('basename', glob("$directory/*.sql") ?: []);
            Checker::same(1, count($files), 'un fichier');
            Checker::same(1, preg_match('/^\d{8}_\d{4}_add_notes\.sql$/', $files[0] ?? ''), 'nom daté');

            $refused = Process::console(['make:migration', 'Ajout-Notes', $directory]);
            Checker::same(1, $refused['code'], 'code (description)');
            Checker::same(true, str_contains($refused['err'], 'description refusée'), 'message (description)');

            $newline = Process::console(['make:migration', "add_notes\n", $directory]);
            Checker::same(1, $newline['code'], 'code (retour à la ligne final)');

            $missing = Process::console(['make:migration', 'add_notes']);
            Checker::same(1, $missing['code'], 'code (argument manquant)');
            Checker::same(true, str_contains($missing['err'], 'Usage :'), 'usage affiché');
        } finally {
            TempDir::remove($directory);
        }
    },
    'migrate : refuse le fichier pas encore écrit, puis applique, puis rien' => function () use ($sqliteEnv): void {
        $directory = TempDir::create();
        mkdir("$directory/migrations");

        try {
            Process::console(['make:migration', 'create_notes', "$directory/migrations"]);
            $migrate = static fn (): array => Process::console(
                ['migrate', "$directory/migrations"],
                $sqliteEnv($directory),
            );

            $empty = $migrate();
            Checker::same(1, $empty['code'], 'code (fichier vide)');
            Checker::same(true, str_contains($empty['err'], 'Migration illisible ou vide'), 'message (fichier vide)');

            $file = (glob("$directory/migrations/*.sql") ?: [''])[0];
            file_put_contents($file, 'CREATE TABLE notes (text TEXT);', FILE_APPEND);
            $first = $migrate();
            Checker::same(0, $first['code'], 'code (premier)');
            Checker::same(true, str_contains($first['out'], 'Migration appliquée : ' . basename($file)), 'appliquée');

            $second = $migrate();
            Checker::same(0, $second['code'], 'code (second)');
            Checker::same("La base est déjà à jour.\n", $second['out'], 'rien à faire');
        } finally {
            TempDir::remove($directory);
        }
    },
];
