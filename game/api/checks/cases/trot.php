<?php

// Trot du Cheval (personnage 0) : avec un 1, un 3 ou un 5, une case de plus.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\Move;

// Case atteinte par le Cheval à la fin du circuit, avec un 1, un 3 puis un 5, et
// s'il a trotté. Écrit à la main, d'après docs/api.md.
$endOfCircuit = [
    48 => [1 => [50, true], 3 => [52, true], 5 => [54, true]],
    49 => [1 => [51, true], 3 => [53, true], 5 => [54, false]],
    50 => [1 => [52, true], 3 => [54, true], 5 => [55, false]],
    51 => [1 => [53, true], 3 => [54, false], 5 => [52, false]],
    52 => [1 => [54, true], 3 => [55, false], 5 => [51, false]],
    53 => [1 => [54, false], 3 => [52, false], 5 => [50, false]],
    54 => [1 => [55, false], 3 => [51, false], 5 => [49, false]],
];

return [
    'Une case de plus avec un 1, un 3 ou un 5, pas avec les autres faces' => function (Checker $check): void {
        $expected = [
            1 => [12, true], 2 => [12, false], 3 => [14, true],
            4 => [14, false], 5 => [16, true], 6 => [16, false],
        ];
        foreach ($expected as $face => [$to, $trot]) {
            $table = (new Table([1 => [10, null, null, null]]))->roll($face)->move(0);
            $check->same($to, $table->pawns(1)[0], "position après un $face");
            $check->same($trot, $table->events[0]->data['trot'], "trot annoncé, face $face");
            $check->same(false, $table->events[0]->data['bounced'], 'recul');
        }
    },
    'Les autres personnages ne trottent jamais' => function (Checker $check): void {
        foreach ([1, 3, 5] as $face) {
            $table = (new Table([1 => [10, 20, 30, 40]]))->roll($face);
            $moves = array_map(fn (Move $move) => [$move->pawn, $move->to, $move->trot], $table->state->moves());
            $check->same([
                [0, 10 + $face + 1, true],
                [1, 20 + $face, false],
                [2, 30 + $face, false],
                [3, 40 + $face, false],
            ], $moves, "déplacements proposés avec un $face");
        }
    },
    'Fin du circuit : il trotte au plus loin jusque devant le couloir (54)' => function (
        Checker $check,
    ) use ($endOfCircuit): void {
        foreach ($endOfCircuit as $from => $faces) {
            foreach ($faces as $face => [$to, $trot]) {
                $table = (new Table([1 => [$from, null, null, null]]))->roll($face)->move(0);
                $data = $table->events[0]->data;
                $check->same([$to, $trot], [$data['to'], $data['trot']], "$from avec un $face");
                $check->same($to, $table->pawns(1)[0], "$from avec un $face : position");
            }
        }
    },
    'Pas de trot dans le couloir : une seule case, avec la bonne face' => function (Checker $check): void {
        foreach ([[56, 3, 57], [58, 5, 59]] as [$from, $face, $to]) {
            $table = (new Table([1 => [$from, null, null, null]]))->roll($face)->move(0);
            $check->same($to, $table->pawns(1)[0], 'position');
            $check->same(false, $table->events[0]->data['trot'], 'trot');
        }
        // Un 1 plus la case du trot feraient 2, la bonne face : ce n'est pas permis.
        $table = (new Table([1 => [55, 10, null, null]]))->roll(1);
        $check->same([1], $table->movable(), 'le Cheval ne bouge pas avec un 1');
    },
    "Pas de trot à la sortie de l'écurie : un 5 ne vaut pas un 6" => function (Checker $check): void {
        $check->true((new Table())->roll(5)->events[0]->data['noMovePossible'], 'aucun déplacement avec un 5');
        $table = (new Table())->roll(6)->move(0);
        $check->same([0, false], [$table->pawns(1)[0], $table->events[0]->data['trot']], 'sortie');
    },
    'Le trot continue entre la case 55 et la case 0' => function (Checker $check): void {
        // Place 4 : 42 + 12 = case 54, puis 42 + 14 = 56, donc case 0.
        $table = (new Table([4 => [12, null, null, null]]))->roll(1)->roll(1)->roll(1);
        $table->roll(1)->move(0);
        $check->same([14, true], [$table->pawns(4)[0], $table->events[0]->data['trot']], 'place 4');
        $check->same([0], $table->state->players[4]->pawnsOnSquare(0), 'personnages sur la case 0');
    },
];
