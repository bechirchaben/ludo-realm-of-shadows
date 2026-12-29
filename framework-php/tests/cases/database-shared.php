<?php

// Cas communs à SQLite et PostgreSQL : le constructeur de requêtes et le Repository sur une vraie base.
// Ce fichier rend une fonction : on lui donne de quoi ouvrir une base vide, elle rend les cas.

declare(strict_types=1);

use App\Lib\Database\Database;
use FrameworkTests\Fixtures\Item;
use FrameworkTests\Fixtures\ItemRepository;
use FrameworkTests\Fixtures\SettingRepository;
use FrameworkTests\Support\Checker;
use FrameworkTests\Support\Databases;

return static function (callable $connect): array {
    // Une base vide pour chaque cas, avec les tables d'essai et trois lignes.
    $fresh = static function () use ($connect): Database {
        $db = $connect();
        Databases::createTables($db);

        foreach ([['Lampe', 'A1'], ['Table', null], ['Chaise', 'C3']] as [$name, $code]) {
            $db->table('items')->insert(['name' => $name, 'code' => $code]);
        }

        return $db;
    };

    return [
        'insert : rend la ligne enregistrée, avec l\'id et les valeurs par défaut' => function () use ($fresh): void {
            $row = $fresh()->table('items')->insert(['name' => 'Tapis']);
            Checker::same(4, $row['id'], 'id rempli par la base');
            Checker::same('Tapis', $row['name'], 'nom');
            Checker::same(null, $row['code'], 'colonne non donnée');
        },
        'first garde le décalage de limit' => function () use ($fresh): void {
            $items = $fresh()->table('items')->orderBy('id');
            Checker::same('Chaise', $items->limit(10, 2)->first()['name'] ?? null, 'limit(10, 2)->first()');
            Checker::same(null, $items->limit(10, 20)->first(), 'décalage au-delà de la fin');
        },
        'first, get, count, whereIn, orderBy, limit' => function () use ($fresh): void {
            $items = $fresh()->table('items');
            Checker::same('Table', $items->where('code', 'IS NULL')->first()['name'] ?? null, 'first');
            Checker::same(null, $items->where('name', '=', 'Absent')->first(), 'first sans résultat');
            $names = array_column($items->select('name')->orderBy('name', 'DESC')->limit(2, 1)->get(), 'name');
            Checker::same(['Lampe', 'Chaise'], $names, 'get trié, limité, décalé');
            Checker::same(2, $items->whereIn('code', ['A1', 'C3', 'Z9'])->count(), 'count avec whereIn');
            Checker::same(0, $items->whereIn('id', [])->count(), 'whereIn vide');
            Checker::same(1, $items->where('name', 'LIKE', 'Ch%')->count(), 'LIKE');
        },
        'Booléens : enregistrés et comparés' => function () use ($fresh): void {
            $items = $fresh()->table('items');
            $items->where('name', '=', 'Table')->update(['active' => false]);
            Checker::same(1, $items->where('active', '=', false)->count(), 'inactifs');
            Checker::same(2, $items->where('active', '=', true)->count(), 'actifs');
        },
        'update et delete : seulement les lignes visées, nombre rendu' => function () use ($fresh): void {
            $items = $fresh()->table('items');
            Checker::same(2, $items->where('code', 'IS NOT NULL')->update(['name' => 'Codé']), 'lignes modifiées');
            Checker::same(1, $items->where('name', '=', 'Table')->delete(), 'lignes supprimées');
            Checker::same(['Codé', 'Codé'], array_column($items->orderBy('id')->get(), 'name'), 'reste');
        },
        'Dans une transaction : tout est annulé si une exception est lancée' => function () use ($fresh): void {
            $db = $fresh();
            Checker::throws(\RuntimeException::class, 'annulation voulue', fn () => $db->transaction(
                function () use ($db): void {
                    $db->table('items')->insert(['name' => 'Fantôme']);
                    $db->table('items')->where('id', '=', 1)->delete();
                    throw new \RuntimeException('annulation voulue');
                },
            ));
            Checker::same(3, $db->table('items')->count(), 'lignes après annulation');
            Checker::same(0, $db->table('items')->where('name', '=', 'Fantôme')->count(), 'insertion annulée');
        },
        'Repository : find et fromRow (un objet Item)' => function () use ($fresh): void {
            $repository = new ItemRepository($fresh());
            $item = $repository->find(2);
            Checker::same(true, $item instanceof Item, 'objet rendu');
            Checker::same('Table', $item?->name, 'nom');
            Checker::same(null, $repository->find(99), 'identifiant inconnu');
        },
        'Repository : findBy (null = colonne vide), findAll trié par id' => function () use ($fresh): void {
            $repository = new ItemRepository($fresh());
            $names = static fn (array $items): array => array_map(fn (Item $item): string => $item->name, $items);
            Checker::same(['Table'], $names($repository->findBy(['code' => null])), 'findBy null');
            Checker::same(['Chaise'], $names($repository->findBy(['code' => 'C3', 'active' => true])), 'findBy');
            Checker::same(['Lampe', 'Table', 'Chaise'], $names($repository->findAll()), 'findAll');
        },
        'Repository : insert, update, delete' => function () use ($fresh): void {
            $repository = new ItemRepository($fresh());
            $item = $repository->insert(['name' => 'Tapis', 'code' => 'T4']);
            Checker::same(4, $item->id, 'id du nouvel objet');
            Checker::same(true, $repository->update(4, ['name' => 'Grand tapis']), 'update');
            Checker::same('Grand tapis', $repository->find(4)?->name, 'nom modifié');
            Checker::same(false, $repository->update(99, ['name' => 'x']), 'update inconnu');
            Checker::same(true, $repository->delete(4), 'delete');
            Checker::same(false, $repository->delete(4), 'delete déjà fait');
        },
        'Repository : autre clé primaire, lignes en tableaux' => function () use ($fresh): void {
            $repository = new SettingRepository($fresh());
            $repository->insert(['name' => 'langue', 'value' => 'fr']);
            Checker::same(['name' => 'langue', 'value' => 'fr'], $repository->find('langue'), 'find par nom');
            Checker::same(true, $repository->update('langue', ['value' => 'en']), 'update');
            Checker::same('en', $repository->find('langue')['value'] ?? null, 'valeur modifiée');
        },
    ];
};
