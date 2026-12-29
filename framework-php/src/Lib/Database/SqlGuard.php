<?php

declare(strict_types=1);

namespace App\Lib\Database;

/**
 * Vérifie chaque morceau avant qu'il entre dans une requête construite par
 * QueryBuilder : noms de table et de colonne, opérateurs, sens de tri, valeurs.
 * Ce qui n'est pas dans les règles est refusé par une \LogicException : c'est le
 * code qui est faux, pas la requête HTTP.
 *
 * Un nom accepté n'est pas mis entre guillemets : un mot réservé du SQL (order,
 * user…) comme nom de colonne donne une erreur SQL ; l'écrire en SQL à la main.
 */
final class SqlGuard
{
    // Lettres, chiffres et _, sans commencer par un chiffre ; un seul point permis (« table.colonne »).
    // D : « $ » est vraiment la fin du texte (sans D, un « \n » final serait accepté).
    private const string NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/D';
    private const array OPERATORS = ['=', '<>', '!=', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];
    private const array NULL_OPERATORS = ['IS NULL', 'IS NOT NULL'];
    private const array DIRECTIONS = ['ASC', 'DESC'];

    public static function name(string $name): string
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new \LogicException("Nom de table ou de colonne refusé : « $name »");
        }

        return $name;
    }

    /**
     * L'opérateur en majuscules, s'il est autorisé.
     */
    public static function operator(string $operator): string
    {
        $operator = strtoupper(trim($operator));

        if (!in_array($operator, [...self::OPERATORS, ...self::NULL_OPERATORS], true)) {
            throw new \LogicException("Opérateur non autorisé : $operator");
        }

        return $operator;
    }

    /**
     * Vrai pour IS NULL et IS NOT NULL, qui ne prennent pas de valeur.
     */
    public static function isNullOperator(string $operator): bool
    {
        return in_array($operator, self::NULL_OPERATORS, true);
    }

    public static function direction(string $direction): string
    {
        $direction = strtoupper($direction);

        if (!in_array($direction, self::DIRECTIONS, true)) {
            throw new \LogicException("Sens de tri non autorisé : $direction (ASC ou DESC)");
        }

        return $direction;
    }

    /**
     * Les seules valeurs que Database sait lier : entier, texte, booléen (et null
     * si $nullable). Un tableau (du JSON, par exemple) doit être encodé avant.
     */
    public static function value(string $column, mixed $value, bool $nullable = false): int|string|bool|null
    {
        if (is_int($value) || is_string($value) || is_bool($value) || ($nullable && $value === null)) {
            return $value;
        }

        throw new \LogicException(
            'Valeur de type ' . get_debug_type($value) . " pour $column : entier, texte ou booléen attendu."
        );
    }

    /**
     * Une ligne à écrire (colonne => valeur), vérifiée. Les noms sont des colonnes
     * de la table de la requête : « table.colonne » n'a pas de sens ici, il est refusé.
     *
     * @param array<mixed> $row
     * @return array{0: list<string>, 1: list<int|string|bool|null>} les colonnes et leurs valeurs
     */
    public static function row(array $row, string $method): array
    {
        if ($row === []) {
            throw new \LogicException("$method demande au moins une colonne.");
        }

        $columns = [];
        $values = [];

        foreach ($row as $column => $value) {
            if (str_contains((string) $column, '.')) {
                throw new \LogicException("$method : nom de colonne sans « table. » attendu, reçu « $column »");
            }

            $columns[] = self::name((string) $column);
            $values[] = self::value((string) $column, $value, true);
        }

        return [$columns, $values];
    }
}
