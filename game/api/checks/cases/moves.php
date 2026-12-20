<?php

// Sortie de l'écurie, circuit, couloir et arrivée. Le détail de l'arrivée (entrée
// exacte, recul, case par case) est dans arrival.php, celui du Cheval (personnage 0,
// qui avance parfois d'une case de plus) dans trot.php.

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
        $check->same([0, 1, 2, 3], $table->movable(), 'personnages jouables');
        $table->move(2);
        $check->same([null, null, 0, null], $table->pawns(1), 'personnages');
        $check->same(
            [
                'pawn' => 2, 'from' => null, 'to' => 0, 'bounced' => false, 'trot' => false, 'shadow' => false,
                'jump' => false,
                'captured' => [], 'resisted' => [], 'arrived' => false, 'extraRoll' => true,
            ],
            $table->events[0]->data,
            'événement',
        );
    },
    'Un 6 peut aussi déplacer un personnage déjà sorti, au choix' => function (Checker $check): void {
        $table = (new Table([1 => [10, null, 58, 60]]))->roll(6);
        $check->same([0, 1], $table->movable(), 'sortir ou avancer');
        $table->move(0);
        $check->same([16, null, 58, 60], $table->pawns(1), 'personnages');
    },
    'Un déplacement vaut exactement la face du dé (sauf pour le Cheval)' => function (Checker $check): void {
        foreach ([1, 2, 3, 4, 5, 6] as $face) {
            foreach ([1, 2, 3] as $pawn) {
                $pawns = [null, null, null, null];
                $pawns[$pawn] = 10;
                $table = (new Table([1 => $pawns]))->roll($face)->move($pawn);
                $check->same(10 + $face, $table->pawns(1)[$pawn], "personnage $pawn après un $face");
            }
        }
    },
    'Choisir un personnage qui ne peut pas jouer est refusé' => function (Checker $check): void {
        $table = (new Table([1 => [10, null, 58, 60]]))->roll(4);
        $check->same([0], $table->movable(), 'personnages jouables');
        foreach ([1, 2, 3, 4] as $pawn) {
            $check->refused('ILLEGAL_MOVE', fn () => $table->move($pawn));
        }
        $check->same('move', $table->step(), 'étape inchangée');
    },
    'Tour complet du circuit, puis couloir et arrivée, case par case' => function (Checker $check): void {
        $table = new Table([1 => [60, 60, 0, 60]]);
        $squares = [];
        // Un 1 suffit jusqu'à la case 55 ; ensuite, le numéro de la case suivante.
        $laneFaces = [56 => 2, 57 => 3, 58 => 4, 59 => 5, 60 => 6];
        for ($progress = 1; $progress <= 60; $progress++) {
            $table->roll($laneFaces[$progress] ?? 1)->move(2);
            $check->same($progress, $table->pawns(1)[2], 'progress');
            $squares[] = Board::circuitSquare(1, $progress);
            for ($i = 0; $i < 3 && $progress < 60; $i++) {
                $table->roll(1); // Les 3 autres joueurs ne peuvent pas bouger.
            }
        }
        $check->same(range(1, 54), array_slice($squares, 0, 54), 'cases du circuit');
        $check->same([null, null, null, null, null, null], array_slice($squares, 54), 'couloir et arrivée');
    },
    'Entrée dans le couloir sans arrêt obligatoire devant, mais jamais plus loin que la case 1' => function (
        Checker $check,
    ): void {
        $table = (new Table([1 => [52, null, null, null]]))->roll(3)->move(0);
        $check->same(55, $table->pawns(1)[0], '52 avec un 3 : case 1 du couloir');
        $table = (new Table([1 => [52, null, null, null]]))->roll(5)->move(0);
        $check->same(51, $table->pawns(1)[0], '52 avec un 5 : recul');
    },
    'Le circuit a 56 cases, chaque camp en parcourt 55' => function (Checker $check): void {
        // Case que chaque camp n'emprunte pas : celle juste avant son départ.
        $skipped = [1 => 55, 2 => 13, 3 => 27, 4 => 41];
        foreach ($skipped as $seat => $expected) {
            $squares = array_map(fn (int $progress) => Board::circuitSquare($seat, $progress), range(0, 54));
            $check->same(55, count(array_unique($squares)), "cases différentes, place $seat");
            $check->same([$expected], array_values(array_diff(range(0, 55), $squares)), "case évitée, place $seat");
            $check->same(null, Board::circuitSquare($seat, 55), "couloir, place $seat");
        }
    },
    'Chaque camp part de la case 14 × (place - 1) et boucle après la case 55' => function (Checker $check): void {
        $starts = array_map(fn (int $seat) => Board::circuitSquare($seat, 0), [1, 2, 3, 4]);
        $check->same([0, 14, 28, 42], $starts, 'départs');
        $check->same(55, Board::circuitSquare(4, 13), 'dernière case');
        $check->same(0, Board::circuitSquare(4, 14), 'retour à la case 0');
        $check->same(40, Board::circuitSquare(4, 54), 'dernière case du camp 4 avant son couloir');
    },
    "L'arrivée demande le nombre exact" => function (Checker $check): void {
        $table = (new Table([1 => [59, 10, null, null]]))->roll(5);
        $check->same([1], $table->movable(), 'un 5 ne suffit pas');
        $check->refused('ILLEGAL_MOVE', fn () => $table->move(0));

        $table = (new Table([1 => [59, 10, null, null]]))->roll(6)->move(0);
        $check->same(60, $table->pawns(1)[0], 'progress');
        $check->true($table->events[0]->data['arrived'], 'arrivée annoncée');
        $check->same(1, $table->activeSeat(), 'relance, parce que la face est un 6');
    },
];
