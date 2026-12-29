<?php

// Base PostgreSQL de test (FRAMEWORK_PG_DSN) : les cas communs, puis le Migrator avec son verrou.
// Chaque cas part d'un schéma framework_checks vide (voir Databases) : aucune autre table n'est touchée.

declare(strict_types=1);

use App\Lib\Database\Database;
use App\Lib\Database\Migrator;
use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Databases;
use FrameworkTests\Support\TempDir;

$connect = Databases::resetPostgres(...);

// Lance $check avec un dossier de migrations (fichier => SQL) et la base, puis range le dossier.
$withMigrations = static function (array $files, callable $check) use ($connect): void {
    $directory = TempDir::create();

    try {
        foreach ($files as $name => $sql) {
            file_put_contents("$directory/$name", $sql);
        }

        $check($connect(), $directory);
    } finally {
        TempDir::remove($directory);
    }
};

// Nombre de verrous du Migrator encore tenus (0 : rendu).
$locks = static fn (Database $db): mixed => $db->fetchOne(
    "SELECT COUNT(*) AS total FROM pg_locks WHERE locktype = 'advisory' AND objid = ?",
    [Migrator::DEFAULT_LOCK_ID],
)['total'] ?? null;

return [
    ...(require __DIR__ . '/database-shared.php')($connect),
    'Migrator : verrou pris puis rendu, deuxième lancement sans effet' => function () use (
        $withMigrations,
        $locks,
    ): void {
        $withMigrations([
            '20260101_0900_create.sql' => 'CREATE TABLE checks_notes (text TEXT);',
            '20260102_0900_fill.sql' => "INSERT INTO checks_notes VALUES ('a');",
        ], function (Database $db, string $directory) use ($locks): void {
            $migrator = new Migrator($db, $directory);
            Checker::same(['20260101_0900_create.sql', '20260102_0900_fill.sql'], $migrator->run(), 'premier');
            Checker::same([], $migrator->run(), 'second');
            Checker::same(1, $db->table('checks_notes')->count(), 'SQL joué une fois');
            Checker::same(0, $locks($db), 'verrou rendu');
        });
    },
    'Migrator : migration en échec, verrou rendu et fichier non noté' => function () use (
        $withMigrations,
        $locks,
    ): void {
        $withMigrations([
            '20260101_0900_ok.sql' => 'CREATE TABLE checks_notes (text TEXT);',
            '20260102_0900_broken.sql' => 'CREATE TABLE checks_half (id INTEGER);'
                . ' INSERT INTO checks_missing VALUES (1);',
        ], function (Database $db, string $directory) use ($locks): void {
            Checker::throws(
                \RuntimeException::class,
                'Migration 20260102_0900_broken.sql annulée',
                fn () => (new Migrator($db, $directory))->run(),
            );
            $done = array_column($db->fetchAll('SELECT filename FROM schema_migrations'), 'filename');
            Checker::same(['20260101_0900_ok.sql'], $done, 'fichiers notés');
            Checker::same(null, $db->fetchOne("SELECT to_regclass('checks_half') AS name")['name'] ?? null, 'table');
            Checker::same(0, $locks($db), 'verrou rendu');
        });
    },
];
