<?php

declare(strict_types=1);

use App\Lib\Database\Database;

/**
 * Base SQLite en mémoire, neuve pour chaque test, avec une table « items ».
 */
function itemsDatabase(): Database
{
    $db = Database::connect('sqlite::memory:', '', '');
    $db->runScript('
        CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT NOT NULL, note TEXT, done INTEGER NOT NULL DEFAULT 0);
        INSERT INTO items (name) VALUES (\'premier\');
        INSERT INTO items (name) VALUES (\'second\');
    ');

    return $db;
}

return [
    'runScript exécute plusieurs instructions à la suite' => function (): void {
        $count = itemsDatabase()->fetchOne('SELECT COUNT(*) AS n FROM items');

        check($count['n'] === 2, 'deux lignes attendues');
    },

    'fetchOne lit une ligne avec des paramètres « ? »' => function (): void {
        $row = itemsDatabase()->fetchOne('SELECT name FROM items WHERE id = ?', [2]);

        check($row === ['name' => 'second'], 'la ligne 2 est attendue');
    },

    'fetchOne accepte aussi des paramètres nommés' => function (): void {
        $row = itemsDatabase()->fetchOne('SELECT id FROM items WHERE name = :name', ['name' => 'premier']);

        check($row === ['id' => 1], 'la ligne « premier » est attendue');
    },

    'fetchOne renvoie null quand aucune ligne ne correspond' => function (): void {
        check(itemsDatabase()->fetchOne('SELECT * FROM items WHERE id = ?', [99]) === null, 'null attendu');
    },

    'fetchAll renvoie toutes les lignes, dans l\'ordre demandé' => function (): void {
        $rows = itemsDatabase()->fetchAll('SELECT name FROM items ORDER BY id DESC');

        check($rows === [['name' => 'second'], ['name' => 'premier']], 'les deux lignes, de la dernière à la première');
    },

    'null et les booléens sont enregistrés avec leur type' => function (): void {
        $db = itemsDatabase();
        $db->run('INSERT INTO items (name, note, done) VALUES (?, ?, ?)', ['troisième', null, true]);

        $row = $db->fetchOne('SELECT note, done FROM items WHERE name = ?', ['troisième']);

        check($row === ['note' => null, 'done' => 1], 'note vide et done = 1 attendus');
    },

    'Une valeur reçue n\'est jamais lue comme du SQL' => function (): void {
        $db = itemsDatabase();
        $attack = "x'); DROP TABLE items; --";
        $db->run('INSERT INTO items (name) VALUES (?)', [$attack]);

        check($db->fetchOne('SELECT name FROM items WHERE id = 3') === ['name' => $attack], 'le texte doit être enregistré tel quel');
    },

    'Une requête SQL fausse lance une exception' => function (): void {
        checkThrows(fn () => itemsDatabase()->run('SELECT * FROM absent'), \PDOException::class);
    },

    'transaction enregistre tout et renvoie le résultat du travail' => function (): void {
        $db = itemsDatabase();

        $result = $db->transaction(function () use ($db): string {
            $db->run('DELETE FROM items WHERE id = ?', [1]);
            return 'fait';
        });

        check($result === 'fait', 'le résultat du travail doit être renvoyé');
        check($db->fetchOne('SELECT COUNT(*) AS n FROM items') === ['n' => 1], 'la suppression doit être enregistrée');
    },

    'transaction annule tout si le travail lance une exception, puis la relance' => function (): void {
        $db = itemsDatabase();
        $failure = new \RuntimeException('échec au milieu');

        try {
            $db->transaction(function () use ($db, $failure): void {
                $db->run('DELETE FROM items');
                throw $failure;
            });
            check(false, 'l\'exception doit être relancée');
        } catch (\RuntimeException $exception) {
            check($exception === $failure, 'la même exception doit être relancée');
        }

        check($db->fetchOne('SELECT COUNT(*) AS n FROM items') === ['n' => 2], 'la suppression doit être annulée');
    },

    'Une transaction dans une transaction est refusée, et la première est annulée' => function (): void {
        $db = itemsDatabase();

        checkThrows(fn () => $db->transaction(function () use ($db): void {
            $db->run('DELETE FROM items');
            $db->transaction(fn () => null);
        }), \PDOException::class);

        check($db->fetchOne('SELECT COUNT(*) AS n FROM items') === ['n' => 2], 'la suppression doit être annulée');
    },
];
