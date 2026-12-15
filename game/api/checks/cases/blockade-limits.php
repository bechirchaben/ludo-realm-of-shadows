<?php

// Le propriétaire d'un blocage : il le traverse, mais n'y met pas un troisième
// personnage. Et les parties commencées avant cette règle.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

$third = "Deux de vos personnages sont déjà sur cette case : un troisième ne peut pas s'y arrêter.";

return [
    'Le propriétaire traverse son blocage' => function (Checker $check): void {
        foreach ([4, 5, 6] as $face) {
            $table = (new Table([1 => [null, 20, 17, 20]]))->roll($face)->move(2);
            $check->same(17 + $face, $table->pawns(1)[2], "avec un $face");
        }
        // Aussi pendant un recul : 52 avec un 6 retraverse 51 et finit en 50.
        $table = (new Table([1 => [null, 51, 52, 51]]))->roll(6)->move(2);
        $check->same(50, $table->pawns(1)[2], 'recul');
    },
    'Deux personnages par case, jamais trois : circuit, étoile, recul, départ' => function (
        Checker $check,
    ) use ($third): void {
        // Case 20, étoile 23, puis recul (53 avec un 5 revient en 50).
        foreach ([[17, 3, 20], [20, 3, 23], [53, 5, 50]] as [$from, $face, $full]) {
            $table = (new Table([1 => [null, $full, $from, $full]]))->roll($face);
            $check->same([1, 3], $table->movable(), "personnages jouables, case $full");
            $check->same($third, $table->refusal(2), 'message');
        }
        $table = (new Table([1 => [null, 0, null, 0]]))->roll(6);
        $check->same([1, 3], $table->movable(), 'départ occupé');
        $check->same($third, $table->refusal(2), 'message à la sortie');

        $table = (new Table([1 => [null, 20, 17, null]]))->roll(3)->move(2);
        $check->same([null, 20, 20, null], $table->pawns(1), "le deuxième, lui, peut s'arrêter");
    },
    "Pas de limite dans le couloir ni à l'arrivée" => function (Checker $check): void {
        $table = (new Table([1 => [55, 55, 54, 55]]))->roll(1)->move(2);
        $check->same([55, 55, 55, 55], $table->pawns(1), 'quatre sur la case 1 du couloir');
        $table = (new Table([1 => [60, 60, 59, 10]]))->roll(6)->move(2);
        $check->same([60, 60, 60, 10], $table->pawns(1), 'trois arrivés');
    },
    'Personnage qui revient sur sa case : il ne compte pas deux fois' => function (Checker $check): void {
        // 51 avec un 6 revient en 51 : la case contient lui-même et un seul autre.
        $table = (new Table([1 => [null, 51, 51, null]]))->roll(6);
        $check->same([0, 1, 2, 3], $table->movable(), 'personnages jouables');
        $check->same([null, 51, 51, null], $table->move(2)->pawns(1), 'positions');
    },
    'Partie ancienne, 3 ou 4 personnages sur une case : un blocage, et ils peuvent partir' => function (
        Checker $check,
    ) use ($third): void {
        foreach ([[6, 6, 6, null], [6, 6, 6, 6]] as $stack) {
            $table = (new Table([1 => [null, null, 17, 1], 2 => $stack]))->roll(4);
            $check->same([3], $table->movable(), 'la place 1 ne passe pas');
            $table->move(3)->roll(2);
            $check->same(array_keys($stack, 6, true), $table->movable(), 'la place 2 peut les faire partir');
            $check->same(8, $table->move(2)->pawns(2)[2], 'position');
        }
        $table = (new Table([1 => [20, 20, 18, 20]]))->roll(2);
        $check->same($third, $table->refusal(2), 'un quatrième ne peut pas arriver');
        $table = (new Table([1 => [51, 51, 51, 60]]))->roll(6);
        $check->true($table->events[0]->data['noMovePossible'], 'ni revenir sur une pile de trois');
    },
];
