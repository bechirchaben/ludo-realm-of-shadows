<?php

// Captures et cases protégées.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\Board;

return [
    "L'adversaire capturé retourne à l'écurie" => function (Checker $check): void {
        // Place 1 : 15 + 2 = case 17. Place 2 : 13 + 4 = case 17.
        $table = (new Table([1 => [15, null, null, null], 2 => [4, 30, null, null]]))->roll(2)->move(0);
        $check->same([null, 30, null, null], $table->pawns(2), 'joueur 2');
        $check->same([['playerId' => 20, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same(2, $table->activeSeat(), 'pas de bonus pour la capture');
    },
    "Le personnage capturé a de nouveau besoin d'un 6" => function (Checker $check): void {
        $table = (new Table([1 => [15, null, null, null], 2 => [4, null, null, null]]))->roll(2)->move(0);
        $table->roll(5);
        $check->true($table->events[0]->data['noMovePossible'], 'bloqué avec un 5');
        $table->roll(1)->roll(1)->roll(1)->move(0)->roll(6)->move(0);
        $check->same(0, $table->pawns(2)[0], 'ressorti avec un 6');
    },
    'Capture de plusieurs personnages, de plusieurs camps' => function (Checker $check): void {
        // Case 30 : place 2 en 17, place 3 en 4, place 4 en 43.
        $table = (new Table([
            1 => [25, 30, null, null],
            2 => [17, 17, null, null],
            3 => [4, null, null, null],
            4 => [null, null, null, 43],
        ]))->roll(5)->move(0);
        $check->same([
            ['playerId' => 20, 'pawn' => 0],
            ['playerId' => 20, 'pawn' => 1],
            ['playerId' => 30, 'pawn' => 0],
            ['playerId' => 40, 'pawn' => 3],
        ], $table->events[0]->data['captured'], 'captures');
        $check->same([30, 30, null, null], $table->pawns(1), 'même camp : case partagée');
    },
    'Passer par-dessus un adversaire ne le capture pas' => function (Checker $check): void {
        $table = (new Table([1 => [15, null, null, null], 2 => [4, null, null, null]]))->roll(3)->move(0);
        $check->same([4, null, null, null], $table->pawns(2), 'joueur 2');
    },
    'Pas de capture sur les 8 cases protégées' => function (Checker $check): void {
        foreach ([8, 13, 21, 26, 34, 39, 47] as $square) {
            $opponent = ($square - 13 + 52) % 52;
            $check->same($square, Board::circuitSquare(2, $opponent), 'même case');
            $table = new Table([1 => [$square - 1, null, null, null], 2 => [$opponent, null, null, null]]);
            $table->roll(1)->move(0);
            $check->same([], $table->events[0]->data['captured'], "captures sur la case $square");
            $check->same($opponent, $table->pawns(2)[0], 'adversaire');
        }
        // 8e case protégée : la case 0, où sort le joueur 1 (place 2 en 39).
        $table = (new Table([2 => [39, null, null, null]]))->roll(6)->move(0);
        $check->same([], $table->events[0]->data['captured'], 'captures à la sortie');
    },
    'Pas de capture dans un couloir ni à la même distance ailleurs' => function (Checker $check): void {
        foreach ([[51, 2, 52], [50, 1, 51], [49, 2, 51], [10, 2, 12]] as [$from, $face, $opponent]) {
            $table = (new Table([1 => [$from, null, null, null], 2 => [$opponent, null, null, null]]));
            $table->roll($face)->move(0);
            $check->same($opponent, $table->pawns(1)[0], 'même distance');
            $check->same([], $table->events[0]->data['captured'], 'captures');
            $check->same($opponent, $table->pawns(2)[0], 'adversaire');
        }
    },
];
