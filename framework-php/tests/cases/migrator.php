<?php

// Migrator sur SQLite en mémoire (sans le verrou pg_advisory_lock, propre à PostgreSQL).

declare(strict_types=1);

use App\Lib\Database\Database;
use App\Lib\Database\Migrator;
use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Databases;
use FrameworkTests\Support\TempDir;

// Lance $check avec un dossier de migrations (fichier => SQL) et une base vide, puis range tout.
$withMigrations = static function (array $files, callable $check): void {
    $directory = TempDir::create();

    try {
        foreach ($files as $name => $sql) {
            file_put_contents("$directory/$name", $sql);
        }

        $check(Databases::sqlite(), $directory);
    } finally {
        TempDir::remove($directory);
    }
};

$done = static fn (Database $db): array => array_column(
    $db->fetchAll('SELECT filename FROM schema_migrations ORDER BY filename'),
    'filename',
);

return [
    'Applique dans l\'ordre des noms ; la deuxième fois, rien' => function () use ($withMigrations, $done): void {
        $withMigrations([
            '20260102_0900_add_note.sql' => "INSERT INTO notes (text) VALUES ('deuxième');",
            '20260101_0900_create_notes.sql' => 'CREATE TABLE notes (text TEXT NOT NULL);',
        ], function (Database $db, string $directory) use ($done): void {
            $migrator = new Migrator($db, $directory, null);
            $expected = ['20260101_0900_create_notes.sql', '20260102_0900_add_note.sql'];
            Checker::same($expected, $migrator->run(), 'premier lancement');
            Checker::same([], $migrator->run(), 'second lancement');
            Checker::same($expected, $done($db), 'schema_migrations');
            Checker::same(1, $db->table('notes')->count(), 'SQL joué une seule fois');
        });
    },
    'Un nouveau fichier : seul lui est appliqué' => function () use ($withMigrations): void {
        $withMigrations(['20260101_0900_create_notes.sql' => 'CREATE TABLE notes (text TEXT);'], function (
            Database $db,
            string $directory,
        ): void {
            (new Migrator($db, $directory, null))->run();
            file_put_contents("$directory/20260103_1000_more.sql", "INSERT INTO notes (text) VALUES ('x');");
            Checker::same(['20260103_1000_more.sql'], (new Migrator($db, $directory, null))->run(), 'appliqués');
        });
    },
    'Migration en échec : annulée sans trace, les autres restent' => function () use ($withMigrations, $done): void {
        $withMigrations([
            '20260101_0900_ok.sql' => 'CREATE TABLE notes (text TEXT);',
            '20260102_0900_broken.sql' => 'CREATE TABLE half (id INTEGER); INSERT INTO missing VALUES (1);',
        ], function (Database $db, string $directory) use ($done): void {
            Checker::throws(
                \RuntimeException::class,
                'Migration 20260102_0900_broken.sql annulée',
                fn () => (new Migrator($db, $directory, null))->run(),
            );
            Checker::same(['20260101_0900_ok.sql'], $done($db), 'schema_migrations');
            $half = $db->fetchAll("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'half'");
            Checker::same([], $half, 'table du fichier en échec');
        });
    },
    'Refus : nom de fichier incorrect' => function () use ($withMigrations): void {
        $withMigrations(['2026_create.sql' => 'SELECT 1;'], function (Database $db, string $directory): void {
            Checker::throws(\RuntimeException::class, 'Nom de migration incorrect : 2026_create.sql', fn () => (
                new Migrator($db, $directory, null)
            )->run());
        });
    },
    'Refus : fichier de commentaires /* … */ seulement' => function () use ($withMigrations): void {
        $withMigrations(['20260101_0900_todo.sql' => "/* À écrire :\n   CREATE TABLE … */\n"], function (
            Database $db,
            string $directory,
        ): void {
            Checker::throws(\RuntimeException::class, 'Migration illisible ou vide', fn () => (
                new Migrator($db, $directory, null)
            )->run());
        });
    },
    'Nom de fichier : un retour à la ligne final est refusé' => function (): void {
        Checker::same(1, preg_match(Migrator::FILE_PATTERN, '20260101_0900_create.sql'), 'nom correct');
        Checker::same(0, preg_match(Migrator::FILE_PATTERN, "20260101_0900_create.sql\n"), 'avec « \\n »');
    },
    'Refus : fichier vide ou seulement des commentaires' => function () use ($withMigrations): void {
        $withMigrations(['20260101_0900_todo.sql' => "-- Migration : todo\n-- Écrire le SQL ici.\n"], function (
            Database $db,
            string $directory,
        ): void {
            Checker::throws(\RuntimeException::class, 'Migration illisible ou vide : 20260101_0900_todo.sql', fn () => (
                new Migrator($db, $directory, null)
            )->run());
        });
    },
    'Refus : dossier introuvable' => function (): void {
        Checker::throws(\RuntimeException::class, 'Dossier de migrations introuvable', fn () => (
            new Migrator(Databases::sqlite(), '/dossier/absent', null)
        )->run());
    },
    'Par défaut, le verrou PostgreSQL est demandé (absent de SQLite)' => function () use ($withMigrations): void {
        $withMigrations(['20260101_0900_a.sql' => 'SELECT 1;'], function (Database $db, string $directory): void {
            Checker::throws(\PDOException::class, 'pg_advisory_lock', fn () => (new Migrator($db, $directory))->run());
        });
    },
];
