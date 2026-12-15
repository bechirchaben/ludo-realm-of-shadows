<?php

// Armure du Chevalier (personnage 1) : seul un 6 le capture.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

// Tout se passe sur la case 20, non protégée : place 1 en 20, place 2 en 6,
// place 3 en 48, place 4 en 34.
$knight2 = ['playerId' => 20, 'pawn' => 1];

/** Captures et armures annoncées par le dernier déplacement. */
$met = fn (Table $table): array => [$table->events[0]->data['captured'], $table->events[0]->data['resisted']];

return [
    'Sans 6, le Chevalier reste : la case est partagée et la main passe' => function (
        Checker $check,
    ) use ($knight2, $met): void {
        foreach ([1, 2, 3, 4, 5] as $face) {
            $table = new Table([1 => [null, null, 20 - $face, null], 2 => [null, 6, null, null]]);
            $table->roll($face)->move(2);
            $check->same([[], [$knight2]], $met($table), "événement avec un $face");
            $check->same([20, 6], [$table->pawns(1)[2], $table->pawns(2)[1]], 'les deux sont sur la case 20');
            $check->same([false, 2], [$table->events[0]->data['extraRoll'], $table->activeSeat()], 'pas de relance');
        }
    },
    'Avec un 6, le Chevalier est capturé' => function (Checker $check) use ($knight2, $met): void {
        $table = new Table([1 => [null, null, 14, null], 2 => [null, 6, null, null]]);
        $table->roll(6)->move(2);
        $check->same([[$knight2], []], $met($table), 'événement');
        $check->same([null, null, null, null], $table->pawns(2), 'joueur 2');
    },
    "Un 5 du Cheval avance de 6 cases, mais ce n'est pas un 6" => function (
        Checker $check,
    ) use ($knight2, $met): void {
        $table = (new Table([1 => [14, null, null, null], 2 => [null, 6, null, null]]))->roll(5)->move(0);
        $check->same([20, true], [$table->pawns(1)[0], $table->events[0]->data['trot']], 'trot');
        $check->same([[], [$knight2]], $met($table), 'événement');
        $check->same(6, $table->pawns(2)[1], 'Chevalier');
    },
    'Les trois autres personnages sont capturés sans 6' => function (Checker $check) use ($met): void {
        foreach ([0, 2, 3] as $victim) {
            $pawns = [null, null, null, null];
            $pawns[$victim] = 6;
            $table = (new Table([1 => [null, null, 18, null], 2 => $pawns]))->roll(2)->move(2);
            $check->same([[['playerId' => 20, 'pawn' => $victim]], []], $met($table), "personnage $victim");
        }
    },
    "L'armure ne sert qu'en défense : le Chevalier capture comme les autres" => function (
        Checker $check,
    ) use ($knight2, $met): void {
        $table = (new Table([1 => [null, 18, null, null], 2 => [6, null, null, null]]))->roll(2)->move(1);
        $check->same([[['playerId' => 20, 'pawn' => 0]], []], $met($table), 'contre un Cheval');
        $table = (new Table([1 => [null, 18, null, null], 2 => [null, 6, null, null]]))->roll(2)->move(1);
        $check->same([[], [$knight2]], $met($table), 'contre un Chevalier');
    },
    "Chevalier et autre ennemi sur la même case : seul l'autre est capturé" => function (
        Checker $check,
    ) use ($knight2, $met): void {
        $positions = [1 => [null, null, 18, null], 2 => [null, 6, null, null], 3 => [null, null, 48, null]];
        $mage3 = ['playerId' => 30, 'pawn' => 2];
        $table = (new Table($positions))->roll(2)->move(2);
        $check->same([[$mage3], [$knight2]], $met($table), 'avec un 2');
        $check->same([6, null], [$table->pawns(2)[1], $table->pawns(3)[2]], 'positions');
        $check->same([true, 1], [$table->events[0]->data['extraRoll'], $table->activeSeat()], 'relance : une capture');

        $positions[1] = [null, null, 14, null];
        $check->same([[$knight2, $mage3], []], $met((new Table($positions))->roll(6)->move(2)), 'avec un 6');
    },
    'Les Chevaliers de plusieurs joueurs résistent ensemble' => function (
        Checker $check,
    ) use ($knight2, $met): void {
        $table = new Table([1 => [null, null, 18, null], 2 => [null, 6, null, null], 4 => [null, 34, null, null]]);
        $table->roll(2)->move(2);
        $check->same([[], [$knight2, ['playerId' => 40, 'pawn' => 1]]], $met($table), 'événement');
        $check->same(2, $table->activeSeat(), 'pas de relance');
    },
    'Case protégée : ni capture, ni armure annoncée' => function (Checker $check) use ($met): void {
        // Étoile de la case 23 (place 2 en 9), avec un 2 puis avec un 6.
        foreach ([2, 6] as $face) {
            $table = new Table([1 => [null, null, 23 - $face, null], 2 => [null, 9, null, null]]);
            $check->same([[], []], $met($table->roll($face)->move(2)), "étoile avec un $face");
            $check->same([23, 9], [$table->pawns(1)[2], $table->pawns(2)[1]], 'case partagée');
        }
        // Départ de la place 1 (place 2 en 42).
        $table = (new Table([2 => [null, 42, null, null]]))->roll(6)->move(2);
        $check->same([[], []], $met($table), 'départ');
        $check->same(42, $table->pawns(2)[1], 'Chevalier');
    },
    'Recul sur un Chevalier : un 5 ne suffit pas, un 6 le capture' => function (
        Checker $check,
    ) use ($knight2, $met): void {
        // Case 50 : place 2 en 36. On y recule depuis 53 avec un 5, ou 52 avec un 6.
        foreach ([[53, 5, [[], [$knight2]]], [52, 6, [[$knight2], []]]] as [$from, $face, $expected]) {
            $table = new Table([1 => [null, null, $from, null], 2 => [null, 36, null, null]]);
            $table->roll($face)->move(2);
            $check->same([50, true], [$table->pawns(1)[2], $table->events[0]->data['bounced']], 'recul');
            $check->same($expected, $met($table), "avec un $face");
        }
    },
    'Passer par-dessus un Chevalier seul est permis' => function (Checker $check) use ($met): void {
        $table = (new Table([1 => [null, null, 18, null], 2 => [null, 6, null, null]]))->roll(4)->move(2);
        $check->same(22, $table->pawns(1)[2], 'position');
        $check->same([[], []], $met($table), 'événement');
    },
];
