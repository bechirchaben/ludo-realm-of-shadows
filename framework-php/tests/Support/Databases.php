<?php

declare(strict_types=1);

namespace FrameworkTests\Support;

use App\Lib\Database\Database;

/**
 * Les bases des contrôles : SQLite en mémoire (toujours là, vidée à chaque
 * appel) et, si on la donne, une base PostgreSQL de test.
 *
 * Sur PostgreSQL, tout se passe dans un schéma à part, framework_checks, créé au
 * début et supprimé à la fin (DROP SCHEMA … CASCADE) : aucune table n'est
 * supprimée ailleurs. Si ce schéma existe déjà au départ, les contrôles refusent
 * de tourner, pour ne jamais effacer ce qui ne leur appartient pas.
 */
final class Databases
{
    private const string SCHEMA = 'framework_checks';

    private static ?Database $postgres = null;

    public static function sqlite(): Database
    {
        return Database::connect('sqlite::memory:', '', '');
    }

    /**
     * Ouvre PostgreSQL (FRAMEWORK_PG_DSN, FRAMEWORK_PG_USER, FRAMEWORK_PG_PASSWORD)
     * et crée le schéma des contrôles.
     *
     * @throws \RuntimeException si le schéma existe déjà
     */
    public static function openPostgres(): void
    {
        $db = Database::connect(
            (string) getenv('FRAMEWORK_PG_DSN'),
            (string) getenv('FRAMEWORK_PG_USER'),
            (string) getenv('FRAMEWORK_PG_PASSWORD'),
        );
        $exists = $db->fetchOne('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?', [self::SCHEMA]);

        if ($exists !== null) {
            throw new \RuntimeException(
                'Le schéma ' . self::SCHEMA . ' existe déjà dans cette base : contrôles PostgreSQL refusés'
                . ' (le supprimer à la main s\'il vient d\'un essai précédent).'
            );
        }

        self::$postgres = $db;
        self::resetPostgres();
    }

    /**
     * La connexion PostgreSQL, avec un schéma des contrôles vide (recréé) : chaque cas part de zéro.
     */
    public static function resetPostgres(): Database
    {
        $db = self::$postgres ?? throw new \LogicException('openPostgres() doit être appelé avant.');
        $db->runScript('DROP SCHEMA IF EXISTS ' . self::SCHEMA . ' CASCADE; CREATE SCHEMA ' . self::SCHEMA);
        // Seulement ce schéma : un nom de table sans préfixe ne peut viser que lui.
        $db->runScript('SET search_path TO ' . self::SCHEMA);

        return $db;
    }

    /**
     * Supprime le schéma des contrôles, s'il a été créé.
     */
    public static function closePostgres(): void
    {
        self::$postgres?->runScript('DROP SCHEMA IF EXISTS ' . self::SCHEMA . ' CASCADE');
        self::$postgres = null;
    }

    /**
     * Crée les tables d'essai « items » et « settings », avec la syntaxe de chaque base.
     */
    public static function createTables(Database $db): void
    {
        $id = $db->driver() === 'pgsql'
            ? 'id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY'
            : 'id INTEGER PRIMARY KEY AUTOINCREMENT';

        $db->runScript("CREATE TABLE items (
            $id,
            name TEXT NOT NULL,
            code TEXT,
            active BOOLEAN NOT NULL DEFAULT TRUE
        )");
        $db->runScript('CREATE TABLE settings (name VARCHAR(50) PRIMARY KEY, value TEXT NOT NULL)');
    }
}
