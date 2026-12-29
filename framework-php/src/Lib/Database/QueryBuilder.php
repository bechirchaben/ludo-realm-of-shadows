<?php

declare(strict_types=1);

namespace App\Lib\Database;

/**
 * Construit une requête SQL simple pas à pas, sur une seule table :
 * $db->table('items')->select('id', 'name')->where('code', '=', $code)->first().
 *
 * Sécurité : les valeurs ne sont jamais collées dans le SQL (elles deviennent des
 * « ? ») ; noms, opérateurs, sens de tri et valeurs sont vérifiés par SqlGuard ;
 * update() et delete() sans where() sont refusés (\LogicException).
 *
 * Chaque méthode rend une copie : une requête de base peut servir plusieurs fois.
 * Pas de jointure ni de sous-requête : pour cela, $db->run() avec du SQL écrit à la main.
 * Les noms ne sont pas mis entre guillemets : une colonne qui porte un mot réservé du
 * SQL (order, user…) donne une erreur SQL ; l'écrire alors en SQL à la main.
 */
final class QueryBuilder
{
    /** @var list<string> */
    private array $columns = ['*'];
    /** @var list<string> conditions du WHERE, reliées par AND */
    private array $conditions = [];
    /** @var list<int|string|bool|null> valeurs des « ? » des conditions, dans l'ordre */
    private array $conditionParams = [];
    /** @var list<string> */
    private array $orders = [];
    private ?int $limit = null;
    private ?int $offset = null;

    public function __construct(private readonly Database $db, private readonly string $table)
    {
        SqlGuard::name($table);
    }

    public function select(string ...$columns): self
    {
        foreach ($columns as $column) {
            // « * » (toutes les colonnes) n'est permis qu'ici.
            if ($column !== '*') {
                SqlGuard::name($column);
            }
        }

        $copy = clone $this;
        $copy->columns = $columns === [] ? ['*'] : array_values($columns);

        return $copy;
    }

    /**
     * where('age', '>=', 18) ; where('deleted_at', 'IS NULL') sans valeur.
     * Plusieurs where() se cumulent (AND).
     */
    public function where(string $column, string $operator, int|string|bool|null $value = null): self
    {
        SqlGuard::name($column);
        $operator = SqlGuard::operator($operator);
        $copy = clone $this;

        if (SqlGuard::isNullOperator($operator)) {
            if ($value !== null) {
                throw new \LogicException("$operator ne prend pas de valeur (colonne $column).");
            }

            $copy->conditions[] = "$column $operator";

            return $copy;
        }

        if ($value === null) {
            // « colonne = NULL » n'est jamais vrai en SQL : erreur classique, refusée.
            throw new \LogicException("Valeur null pour $column : utiliser l'opérateur IS NULL.");
        }

        $copy->conditions[] = "$column $operator ?";
        $copy->conditionParams[] = $value;

        return $copy;
    }

    /**
     * La colonne vaut l'une des valeurs. Liste vide : aucune ligne ne correspond.
     *
     * @param list<int|string|bool> $values
     */
    public function whereIn(string $column, array $values): self
    {
        SqlGuard::name($column);
        $copy = clone $this;

        if ($values === []) {
            // « IN () » n'est pas du SQL valide ; « 1 = 0 » est toujours faux.
            $copy->conditions[] = '1 = 0';

            return $copy;
        }

        foreach ($values as $value) {
            $copy->conditionParams[] = SqlGuard::value($column, $value);
        }

        $copy->conditions[] = "$column IN (" . implode(', ', array_fill(0, count($values), '?')) . ')';

        return $copy;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $copy = clone $this;
        $copy->orders[] = SqlGuard::name($column) . ' ' . SqlGuard::direction($direction);

        return $copy;
    }

    public function limit(int $limit, int $offset = 0): self
    {
        if ($limit < 0 || $offset < 0) {
            throw new \LogicException('limit() demande des nombres positifs ou nuls.');
        }

        $copy = clone $this;
        $copy->limit = $limit;
        $copy->offset = $offset === 0 ? null : $offset;

        return $copy;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function get(): array
    {
        return $this->db->fetchAll(...$this->toSql());
    }

    /**
     * @return array<string, mixed>|null la première ligne, ou null s'il n'y en a pas (le décalage
     *         de limit() est gardé : ->limit(10, 20)->first() rend la 21e ligne)
     */
    public function first(): ?array
    {
        return $this->db->fetchOne(...$this->limit(1, $this->offset ?? 0)->toSql());
    }

    /**
     * Nombre de lignes qui respectent les conditions (le tri et la limite sont ignorés).
     */
    public function count(): int
    {
        return (int) ($this->db->fetchOne(...$this->toCountSql())['total'] ?? 0);
    }

    /**
     * @param array<string, int|string|bool|null> $row colonne => valeur
     * @return array<string, mixed> la ligne enregistrée, avec ce que la base a rempli (id, dates…)
     */
    public function insert(array $row): array
    {
        return $this->db->fetchOne(...$this->toInsertSql($row)) ?? [];
    }

    /**
     * @param array<string, int|string|bool|null> $values colonne => nouvelle valeur
     * @return int nombre de lignes modifiées
     */
    public function update(array $values): int
    {
        return $this->db->run(...$this->toUpdateSql($values))->rowCount();
    }

    /**
     * @return int nombre de lignes supprimées
     */
    public function delete(): int
    {
        return $this->db->run(...$this->toDeleteSql())->rowCount();
    }

    /**
     * Le SQL et ses valeurs, sans rien exécuter (pour vérifier ou afficher).
     *
     * @return array{0: string, 1: list<int|string|bool|null>}
     */
    public function toSql(): array
    {
        $sql = 'SELECT ' . implode(', ', $this->columns) . " FROM {$this->table}" . $this->whereSql();
        $params = $this->conditionParams;

        if ($this->orders !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orders);
        }

        if ($this->limit !== null) {
            $sql .= ' LIMIT ?';
            $params[] = $this->limit;
        }

        if ($this->offset !== null) {
            $sql .= ' OFFSET ?';
            $params[] = $this->offset;
        }

        return [$sql, $params];
    }

    /**
     * @return array{0: string, 1: list<int|string|bool|null>}
     */
    public function toCountSql(): array
    {
        return ["SELECT COUNT(*) AS total FROM {$this->table}" . $this->whereSql(), $this->conditionParams];
    }

    /**
     * @param array<string, int|string|bool|null> $row
     * @return array{0: string, 1: list<int|string|bool|null>}
     */
    public function toInsertSql(array $row): array
    {
        [$columns, $params] = SqlGuard::row($row, 'insert()');
        $marks = implode(', ', array_fill(0, count($columns), '?'));

        return ["INSERT INTO {$this->table} (" . implode(', ', $columns) . ") VALUES ($marks) RETURNING *", $params];
    }

    /**
     * @param array<string, int|string|bool|null> $values
     * @return array{0: string, 1: list<int|string|bool|null>}
     */
    public function toUpdateSql(array $values): array
    {
        $this->requireConditions('update()');
        [$columns, $params] = SqlGuard::row($values, 'update()');
        $assignments = implode(', ', array_map(fn (string $column): string => "$column = ?", $columns));

        return ["UPDATE {$this->table} SET $assignments" . $this->whereSql(), [...$params, ...$this->conditionParams]];
    }

    /**
     * @return array{0: string, 1: list<int|string|bool|null>}
     */
    public function toDeleteSql(): array
    {
        $this->requireConditions('delete()');

        return ["DELETE FROM {$this->table}" . $this->whereSql(), $this->conditionParams];
    }

    private function whereSql(): string
    {
        return $this->conditions === [] ? '' : ' WHERE ' . implode(' AND ', $this->conditions);
    }

    private function requireConditions(string $method): void
    {
        if ($this->conditions === []) {
            throw new \LogicException("$method sans where() est refusé : il toucherait toute la table {$this->table}.");
        }
    }
}
