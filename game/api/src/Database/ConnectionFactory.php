<?php

declare(strict_types=1);

namespace Ludo\Database;

use App\Lib\Database\Database;

/**
 * Ouvre la connexion à PostgreSQL avec les variables d'environnement.
 */
final class ConnectionFactory
{
    public static function fromEnvironment(): Database
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            self::read('DB_HOST'),
            self::read('DB_PORT'),
            self::read('DB_NAME'),
        );

        return Database::connect($dsn, self::read('DB_USER'), self::read('DB_PASSWORD'));
    }

    private static function read(string $name): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            throw new \RuntimeException("La variable d'environnement $name est absente (voir .env.example).");
        }

        return $value;
    }
}
