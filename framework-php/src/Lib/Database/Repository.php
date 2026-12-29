<?php

declare(strict_types=1);

namespace App\Lib\Database;

/**
 * Les opérations courantes sur une table, prêtes à l'emploi : trouver, lister,
 * ajouter, modifier, supprimer. Une classe fille dit seulement sur quelle table
 * elle travaille, et peut transformer chaque ligne en objet :
 *
 *     final class ItemRepository extends Repository
 *     {
 *         protected function table(): string { return 'items'; }
 *         protected function fromRow(array $row): Item { return new Item($row['id'], $row['name']); }
 *     }
 *
 * Pour une requête plus riche, la classe fille ajoute ses méthodes avec
 * $this->query() (QueryBuilder) ou $this->db->run() (SQL écrit à la main).
 *
 * @template T la forme d'une ligne une fois lue (par défaut : le tableau lui-même)
 */
abstract class Repository
{
    public function __construct(protected readonly Database $db)
    {
    }

    /**
     * Le nom de la table.
     */
    abstract protected function table(): string;

    /**
     * La colonne qui identifie une ligne.
     */
    protected function primaryKey(): string
    {
        return 'id';
    }

    /**
     * Transforme une ligne lue en ce que l'application manipule. Par défaut, la
     * ligne reste un tableau ; à redéfinir pour obtenir un objet.
     *
     * Les valeurs arrivent comme la base les rend : un booléen est relu true/false
     * sur PostgreSQL, mais 1/0 sur SQLite ((bool) les rend pareils).
     *
     * @param array<string, mixed> $row
     * @return T
     */
    protected function fromRow(array $row): mixed
    {
        return $row;
    }

    /**
     * @return T|null null si aucune ligne n'a cet identifiant
     */
    public function find(int|string $id): mixed
    {
        $row = $this->query()->where($this->primaryKey(), '=', $id)->first();

        return $row === null ? null : $this->fromRow($row);
    }

    /**
     * Les lignes dont chaque colonne a la valeur donnée (null : la colonne est
     * vide), triées par identifiant.
     *
     * @param array<string, int|string|bool|null> $criteria colonne => valeur
     * @return list<T>
     */
    public function findBy(array $criteria): array
    {
        $query = $this->query();

        foreach ($criteria as $column => $value) {
            $query = $value === null
                ? $query->where((string) $column, 'IS NULL')
                : $query->where((string) $column, '=', $value);
        }

        return $this->fromRows($query->orderBy($this->primaryKey())->get());
    }

    /**
     * @return list<T> toutes les lignes, triées par identifiant
     */
    public function findAll(): array
    {
        return $this->fromRows($this->query()->orderBy($this->primaryKey())->get());
    }

    /**
     * @param array<string, int|string|bool|null> $row colonne => valeur
     * @return T la ligne enregistrée, avec ce que la base a rempli (identifiant, dates…)
     */
    public function insert(array $row): mixed
    {
        return $this->fromRow($this->query()->insert($row));
    }

    /**
     * @param array<string, int|string|bool|null> $values colonne => nouvelle valeur
     * @return bool faux si aucune ligne n'a cet identifiant
     */
    public function update(int|string $id, array $values): bool
    {
        return $this->query()->where($this->primaryKey(), '=', $id)->update($values) > 0;
    }

    /**
     * @return bool faux si aucune ligne n'a cet identifiant
     */
    public function delete(int|string $id): bool
    {
        return $this->query()->where($this->primaryKey(), '=', $id)->delete() > 0;
    }

    /**
     * Une requête sur la table, pour les méthodes propres à la classe fille.
     */
    protected function query(): QueryBuilder
    {
        return $this->db->table($this->table());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<T>
     */
    private function fromRows(array $rows): array
    {
        return array_map(fn (array $row): mixed => $this->fromRow($row), $rows);
    }
}
