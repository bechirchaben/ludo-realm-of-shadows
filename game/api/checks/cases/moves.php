<?php

// Sortie de l'écurie, circuit, couloir et arrivée.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\Board;

return [
    'Seul un 6 sort un personnage, vers sa case de départ' => function (Checker $check): void {
        foreach ([1, 2, 3, 4, 5] as $face) {
            $table = (new Table())->roll($face);
            $check->same(2, $table->activeSeat(), "main passée avec un $face");
        }
        $table = (new Table())->roll(6);
        $check->same([0, 1, 2, 3], $table->state->movablePawns(), 'personnages jouables');
        $table->move(2);
        $check->same([null, null, 0, null], $table->pawns(1), 'personnages');
        $check->same(
            ['pawn' => 2, 'from' => null, 'to' => 0, 'captured' => [], 'arrived' => false],
            $table->events[0]->data,
            'événement',
        );
    },
    'Un 6 peut aussi déplacer un personnage déjà sorti, au choix' => function (Checker $check): void {
        $table = (new Table([1 => [10, null, 54, 56]]))->roll(6);
        $check->same([0, 1], $table->state->movablePawns(), 'sortir ou avancer');
        $table->move(0);
        $check->same([16, null, 54, 56], $table->pawns(1), 'personnages');
    },
    'Un déplacement vaut exactement la face du dé' => function (Checker $check): void {
        foreach ([1, 2, 3, 4, 5, 6] as $face) {
            $table = (new Table([1 => [10, null, null, null]]))->roll($face)->move(0);
            $check->same(10 + $face, $table->pawns(1)[0], "position après un $face");
        }
    },
    'Choisir un personnage qui ne peut pas jouer est refusé' => function (Checker $check): void {
        $table = (new Table([1 => [10, null, 54, 56]]))->roll(5);
        $check->same([0], $table->state->movablePawns(), 'personnages jouables');
        foreach ([1, 2, 3, 4] as $pawn) {
            $check->refused('ILLEGAL_MOVE', fn () => $table->move($pawn));
        }
        $check->same('move', $table->step(), 'étape inchangée');
    },
    'Tour complet du circuit, puis couloir et arrivée, case par case' => function (Checker $check): void {
        $table = new Table([1 => [0, 56, 56, 56]]);
        $squares = [];
        for ($progress = 1; $progress <= 56; $progress++) {
            $table->roll(1)->move(0);
            $check->same($progress, $table->pawns(1)[0], 'progress');
            $squares[] = Board::circuitSquare(1, $progress);
            for ($i = 0; $i < 3 && $progress < 56; $i++) {
                $table->roll(1); // Les 3 autres joueurs ne peuvent pas bouger.
            }
        }
        $check->same(range(1, 50), array_slice($squares, 0, 50), 'cases du circuit');
        $check->same([null, null, null, null, null, null], array_slice($squares, 50), 'couloir et arrivée');
    },
    'Entrée dans le couloir en continu, sans arrêt obligatoire' => function (Checker $check): void {
        $table = (new Table([1 => [48, null, null, null]]))->roll(5)->move(0);
        $check->same(53, $table->pawns(1)[0], 'progress');
    },
    'Chaque camp part de la case 13 × (place - 1) et boucle après la case 51' => function (Checker $check): void {
        $starts = array_map(fn (int $seat) => Board::circuitSquare($seat, 0), [1, 2, 3, 4]);
        $check->same([0, 13, 26, 39], $starts, 'départs');
        $check->same(51, Board::circuitSquare(4, 12), 'dernière case');
        $check->same(0, Board::circuitSquare(4, 13), 'retour à la case 0');
        $check->same(37, Board::circuitSquare(4, 50), 'dernière case du camp 4 avant son couloir');
    },
    "L'arrivée demande le nombre exact" => function (Checker $check): void {
        $table = (new Table([1 => [53, 10, null, null]]))->roll(4);
        $check->same([1], $table->state->movablePawns(), '53 + 4 dépasse');
        $check->refused('ILLEGAL_MOVE', fn () => $table->move(0));

        $table = (new Table([1 => [53, 10, null, null]]))->roll(3)->move(0);
        $check->same(56, $table->pawns(1)[0], 'progress');
        $check->true($table->events[0]->data['arrived'], 'arrivée annoncée');
        $check->same(2, $table->activeSeat(), "pas de relance pour l'arrivée");
    },
];
