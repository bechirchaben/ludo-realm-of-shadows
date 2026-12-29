<?php

// Constructeur de requêtes : SQL produit et paramètres (sans exécuter), puis refus de sécurité.

declare(strict_types=1);

use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Databases;

$items = static fn () => Databases::sqlite()->table('items');

// Vérifie le SQL et les valeurs liées d'un couple [sql, params].
$sql = static function (array $expected, array $actual): void {
    Checker::same($expected[0], $actual[0], 'SQL');
    Checker::same($expected[1], $actual[1], 'paramètres');
};

// Attend une \LogicException dont le message contient $message.
$refuses = static fn (string $message, callable $action) => Checker::throws(\LogicException::class, $message, $action);

return [
    'select par défaut : toutes les colonnes' => function () use ($items, $sql): void {
        $sql(['SELECT * FROM items', []], $items()->toSql());
    },
    'select, where, orderBy, limit (exemple complet)' => function () use ($items, $sql): void {
        $query = $items()->select('id', 'name')->where('code', '=', 'A1')->orderBy('id', 'desc')->limit(1);
        $sql(['SELECT id, name FROM items WHERE code = ? ORDER BY id DESC LIMIT ?', ['A1', 1]], $query->toSql());
    },
    'Plusieurs where : reliés par AND, valeurs dans l\'ordre' => function () use ($items, $sql): void {
        $query = $items()->where('id', '>=', 2)->where('name', 'like', 'a%')->where('active', '=', true);
        $sql(['SELECT * FROM items WHERE id >= ? AND name LIKE ? AND active = ?', [2, 'a%', true]], $query->toSql());
    },
    'IS NULL et IS NOT NULL : sans valeur' => function () use ($items, $sql): void {
        $query = $items()->where('code', 'IS NULL')->where('name', 'is not null');
        $sql(['SELECT * FROM items WHERE code IS NULL AND name IS NOT NULL', []], $query->toSql());
    },
    'whereIn : un « ? » par valeur ; liste vide : rien ne correspond' => function () use ($items, $sql): void {
        $sql(['SELECT * FROM items WHERE id IN (?, ?, ?)', [1, 2, 3]], $items()->whereIn('id', [1, 2, 3])->toSql());
        $sql(['SELECT * FROM items WHERE 1 = 0', []], $items()->whereIn('id', [])->toSql());
    },
    'limit avec décalage, et nom « table.colonne »' => function () use ($items, $sql): void {
        $query = $items()->orderBy('items.name')->limit(10, 20);
        $sql(['SELECT * FROM items ORDER BY items.name ASC LIMIT ? OFFSET ?', [10, 20]], $query->toSql());
    },
    'count : conditions gardées, tri et limite ignorés' => function () use ($items, $sql): void {
        $query = $items()->where('active', '=', true)->orderBy('id')->limit(5);
        $sql(['SELECT COUNT(*) AS total FROM items WHERE active = ?', [true]], $query->toCountSql());
    },
    'insert : colonnes, « ? » et RETURNING *' => function () use ($items, $sql): void {
        $sql(
            ['INSERT INTO items (name, code) VALUES (?, ?) RETURNING *', ['Lampe', null]],
            $items()->toInsertSql(['name' => 'Lampe', 'code' => null]),
        );
    },
    'update : valeurs du SET, puis celles du WHERE' => function () use ($items, $sql): void {
        $sql(
            ['UPDATE items SET name = ?, active = ? WHERE id = ?', ['Table', false, 7]],
            $items()->where('id', '=', 7)->toUpdateSql(['name' => 'Table', 'active' => false]),
        );
    },
    'delete : avec ses conditions' => function () use ($items, $sql): void {
        $sql(['DELETE FROM items WHERE id IN (?, ?)', [4, 5]], $items()->whereIn('id', [4, 5])->toDeleteSql());
    },
    'Chaque méthode rend une copie : la requête de base ne change pas' => function () use ($items): void {
        $base = $items()->where('active', '=', true);
        $base->where('id', '=', 1);
        $base->orderBy('id');
        Checker::same('SELECT * FROM items WHERE active = ?', $base->toSql()[0], 'SQL de base');
    },
    'Une valeur malveillante reste une valeur liée, jamais du SQL' => function () use ($items, $sql): void {
        $injection = "x' OR '1'='1";
        $sql(['SELECT * FROM items WHERE name = ?', [$injection]], $items()->where('name', '=', $injection)->toSql());
    },
    'Refus : nom de colonne malveillant' => function () use ($items, $refuses): void {
        foreach (['name; DROP TABLE items', 'name--', 'a.b.c', '1name', 'na me', '*'] as $name) {
            $refuses("Nom de table ou de colonne refusé : « $name »", fn () => $items()->where($name, '=', 1));
        }
        $refuses('refusé', fn () => $items()->select('id, password'));
        $refuses('refusé', fn () => $items()->orderBy('id; DELETE FROM items'));
        $refuses('refusé', fn () => $items()->toInsertSql(['name) VALUES (1); --' => 'x']));
        // Sans le modificateur D, « $ » accepterait un retour à la ligne final.
        $refuses("Nom de table ou de colonne refusé : « name\n »", fn () => $items()->where("name\n", '=', 1));
    },
    'Refus : « table.colonne » dans insert et update' => function () use ($items, $refuses): void {
        $refuses('insert() : nom de colonne sans « table. » attendu', fn () => $items()
            ->toInsertSql(['items.name' => 'x']));
        $refuses('update() : nom de colonne sans « table. » attendu', fn () => $items()
            ->where('id', '=', 1)
            ->toUpdateSql(['items.name' => 'x']));
    },
    'Refus : nom de table malveillant' => function () use ($refuses): void {
        $refuses('refusé', fn () => Databases::sqlite()->table('items WHERE 1=1'));
    },
    'Refus : opérateur inconnu, sens de tri inconnu' => function () use ($items, $refuses): void {
        $refuses('Opérateur non autorisé : OR', fn () => $items()->where('id', 'OR', 1));
        $refuses('Opérateur non autorisé', fn () => $items()->where('id', '= 1 --', 1));
        $refuses('Sens de tri non autorisé', fn () => $items()->orderBy('id', 'RANDOM'));
    },
    'Refus : « = null » (jamais vrai) et valeur donnée à IS NULL' => function () use ($items, $refuses): void {
        $refuses('utiliser l\'opérateur IS NULL', fn () => $items()->where('code', '=', null));
        $refuses('ne prend pas de valeur', fn () => $items()->where('code', 'IS NULL', 'x'));
    },
    'Refus : update et delete sans where' => function () use ($items, $refuses): void {
        $refuses('update() sans where() est refusé', fn () => $items()->update(['name' => 'x']));
        $refuses('delete() sans where() est refusé', fn () => $items()->delete());
    },
    'Refus : type de valeur non lié, ligne vide, limite négative' => function () use ($items, $refuses): void {
        $refuses('Valeur de type array', fn () => $items()->toInsertSql(['name' => ['x']]));
        $refuses('Valeur de type float', fn () => $items()->whereIn('id', [1.5]));
        $refuses('insert() demande au moins une colonne', fn () => $items()->toInsertSql([]));
        $refuses('positifs ou nuls', fn () => $items()->limit(-1));
    },
];
