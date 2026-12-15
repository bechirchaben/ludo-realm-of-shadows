<?php

// Captures et cases protégées. L'armure du Chevalier (personnage 1) est vérifiée
// dans armor.php, la relance après une capture dans extra-roll.php.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\Board;

return [
    "L'adversaire capturé retourne à l'écurie" => function (Checker $check): void {
        // Place 1 : 15 + 2 = case 17. Place 2 : 14 + 3 = case 17.
        $table = (new Table([1 => [15, null, null, null], 2 => [3, 30, null, null]]))->roll(2)->move(0);
        $check->same([null, 30, null, null], $table->pawns(2), 'joueur 2');
        $check->same([['playerId' => 20, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'le même joueur relance');
    },
    "Le personnage capturé a de nouveau besoin d'un 6" => function (Checker $check): void {
        $table = (new Table([1 => [15, null, null, null], 2 => [3, null, null, null]]))->roll(2)->move(0);
        // La place 1 relance d'abord, parce qu'elle a capturé.
        $table->roll(2)->move(0)->roll(5);
        $check->true($table->events[0]->data['noMovePossible'], 'bloqué avec un 5');
        $table->roll(1)->roll(1)->roll(1)->move(0)->roll(6)->move(0);
        $check->same(0, $table->pawns(2)[0], 'ressorti avec un 6');
    },
    'Capture de plusieurs personnages, de plusieurs camps' => function (Checker $check): void {
        // Case 30 : place 2 en 16, place 3 en 2, place 4 en 44. Un seul personnage
        // par camp adverse : à deux, ils forment un blocage (blockade.php).
        $table = (new Table([
            1 => [30, null, 25, null],
            2 => [16, 17, null, null],
            3 => [2, null, null, null],
            4 => [null, null, null, 44],
        ]))->roll(5)->move(2);
        $check->same([
            ['playerId' => 20, 'pawn' => 0],
            ['playerId' => 30, 'pawn' => 0],
            ['playerId' => 40, 'pawn' => 3],
        ], $table->events[0]->data['captured'], 'captures');
        $check->same([30, null, 30, null], $table->pawns(1), 'même camp : case partagée');
        $check->same([null, 17, null, null], $table->pawns(2), 'voisin intact');
    },
    'Passer par-dessus un adversaire ne le capture pas' => function (Checker $check): void {
        $table = (new Table([1 => [15, null, null, null], 2 => [3, null, null, null]]))->roll(3)->move(0);
        $check->same([3, null, null, null], $table->pawns(2), 'joueur 2');
    },
    "Capture sur une case d'angle, entre tous les camps" => function (Checker $check): void {
        // Case 5 : place 1 en 5, place 2 en 47, place 3 en 33, place 4 en 19.
        $table = (new Table([
            1 => [3, null, null, null],
            2 => [47, null, null, null],
            3 => [33, null, null, null],
            4 => [19, null, null, null],
        ]))->roll(2)->move(0);
        $check->same([
            ['playerId' => 20, 'pawn' => 0],
            ['playerId' => 30, 'pawn' => 0],
            ['playerId' => 40, 'pawn' => 0],
        ], $table->events[0]->data['captured'], 'captures sur la case 5');
        // Les 4 cases d'angle, et la position de la place 2 sur chacune. Le Mage
        // (personnage 2) avance d'une seule case avec un 1.
        foreach ([5 => 47, 19 => 5, 33 => 19, 47 => 33] as $square => $opponent) {
            $table = new Table([1 => [null, null, $square - 1, null], 2 => [$opponent, null, null, null]]);
            $table->roll(1)->move(2);
            $check->same(null, $table->pawns(2)[0], "capture sur la case $square");
        }
    },
    'Captures entre les camps opposés 2 et 4, dans les deux sens' => function (Checker $check): void {
        // Place 2 : 14 + 30 + 2 = case 46. Place 4 : 42 + 4 = case 46.
        $table = new Table([2 => [30, null, null, null], 4 => [4, 9, null, null]]);
        $table->roll(1)->roll(2)->move(0);
        $check->same([['playerId' => 40, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([null, 9, null, null], $table->pawns(4), 'place 4');

        // Place 4 : 42 + 18 + 2 = 62, donc case 6 après un tour. Place 2 : 14 + 48 = 62, case 6.
        $table = new Table([2 => [48, 20, null, null], 4 => [18, null, null, null]]);
        $table->roll(1)->roll(1)->move(1)->roll(1)->roll(2)->move(0);
        $check->same([['playerId' => 20, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([null, 21, null, null], $table->pawns(2), 'place 2');
    },
    'Les cases protégées sont les 4 départs et les 4 étoiles, aucune autre' => function (Checker $check): void {
        $safe = array_values(array_filter(range(0, 55), fn (int $square) => Board::isSafeSquare($square)));
        $check->same([0, 9, 14, 23, 28, 37, 42, 51], $safe, 'cases protégées');
    },
    'Pas de capture sur les 8 cases protégées' => function (Checker $check): void {
        foreach ([9, 14, 23, 28, 37, 42, 51] as $square) {
            $opponent = ($square - 14 + 56) % 56;
            $check->same($square, Board::circuitSquare(2, $opponent), 'même case');
            $table = new Table([1 => [null, null, $square - 1, null], 2 => [$opponent, null, null, null]]);
            $table->roll(1)->move(2);
            $check->same($square, $table->pawns(1)[2], 'position');
            $check->same([], $table->events[0]->data['captured'], "captures sur la case $square");
            $check->same($opponent, $table->pawns(2)[0], 'adversaire');
        }
        // 8e case protégée : la case 0, où sort le joueur 1 (place 2 en 42).
        $table = (new Table([2 => [42, null, null, null]]))->roll(6)->move(0);
        $check->same([], $table->events[0]->data['captured'], 'captures à la sortie');
    },
    'Pas de capture dans un couloir ni à la même distance ailleurs' => function (Checker $check): void {
        foreach ([[55, 2, 56], [54, 1, 55], [53, 2, 55], [10, 2, 12]] as [$from, $face, $opponent]) {
            $table = (new Table([1 => [$from, null, null, null], 2 => [$opponent, null, null, null]]));
            $table->roll($face)->move(0);
            $check->same($opponent, $table->pawns(1)[0], 'même distance');
            $check->same([], $table->events[0]->data['captured'], 'captures');
            $check->same($opponent, $table->pawns(2)[0], 'adversaire');
        }
    },
];
