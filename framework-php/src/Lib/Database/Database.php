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

    /**
     * Ouvre la connexion décrite par les variables d'environnement (aucun secret
     * dans le code) :
     * - DB_DSN, s'il est donné, est utilisé tel quel (« sqlite:/chemin/base.sqlite »),
     *   avec DB_USER et DB_PASSWORD facultatifs ;
     * - sinon, PostgreSQL avec DB_HOST, DB_PORT, DB_NAME, DB_USER et DB_PASSWORD.
     *
     * @throws \RuntimeException si une variable obligatoire manque
     */
    public static function fromEnvironment(): self
    {
        $dsn = self::environment('DB_DSN', false);

        if ($dsn !== '') {
            return self::connect($dsn, self::environment('DB_USER', false), self::environment('DB_PASSWORD', false));
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            self::environment('DB_HOST'),
            self::environment('DB_PORT'),
            self::environment('DB_NAME'),
        );

        return self::connect($dsn, self::environment('DB_USER'), self::environment('DB_PASSWORD'));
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
     * Commence une requête construite pas à pas sur la table $table :
     * $db->table('items')->where('id', '=', 3)->first().
     */
    public function table(string $table): QueryBuilder
    {
        return new QueryBuilder($this, $table);
    }

    /**
     * Le type de base : « pgsql », « sqlite »… (pour ce qui n'existe que sur l'une d'elles).
     */
    public function driver(): string
    {
        return (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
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

    /**
     * @param bool $required faux : une variable absente donne un texte vide
     * @throws \RuntimeException si la variable obligatoire est absente ou vide
     */
    private static function environment(string $name, bool $required = true): string
    {
        $value = getenv($name);

        if (($value === false || $value === '') && $required) {
            throw new \RuntimeException("La variable d'environnement $name est absente.");
        }

        return $value === false ? '' : $value;
    }
}
