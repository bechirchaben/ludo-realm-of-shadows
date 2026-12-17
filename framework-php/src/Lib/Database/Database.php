<?php

declare(strict_types=1);

namespace App\Lib\Database;

use PDO;
use PDOStatement;

/**
 * Accès à une base SQL avec PDO : requêtes préparées et transactions.
 *
 * Les valeurs passent toujours par $params ; elles ne sont jamais collées dans
 * le texte de la requête.
 */
class Database
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public static function connect(
        string $dsn,
        string $user,
        #[\SensitiveParameter] string $password,
    ): self {
        return new self(new PDO($dsn, $user, $password, [
            // Une erreur SQL lance une exception au lieu de passer inaperçue.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Vraies requêtes préparées : la base reçoit la requête et les valeurs séparément.
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]));
    }

    /**
     * Prépare et exécute une requête.
     *
     * @param array<int|string, int|string|bool|null> $params liste pour des « ? », ou noms pour des « :nom »
     */
    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            // Les « ? » sont numérotés à partir de 1 par PDO.
            $statement->bindValue(is_int($key) ? $key + 1 : $key, $value, $type);
        }

        $statement->execute();

        return $statement;
    }

    /**
     * Première ligne du résultat, ou null s'il n'y en a pas.
     *
     * @param array<int|string, int|string|bool|null> $params
     * @return array<string, mixed>|null
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<int|string, int|string|bool|null> $params
     * @return list<array<string, mixed>>
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    /**
     * Exécute un fichier SQL de plusieurs instructions (une migration, par
     * exemple). Réservé au SQL écrit par les développeurs : aucune valeur
     * reçue de l'extérieur ne doit s'y trouver.
     */
    public function runScript(string $sql): void
    {
        $this->pdo->exec($sql);
    }

    /**
     * Exécute $work dans une transaction : tout est enregistré, ou rien du tout
     * si une exception est lancée.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}
