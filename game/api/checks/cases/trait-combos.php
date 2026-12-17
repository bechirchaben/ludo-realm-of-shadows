<?php

// Trot, armure, blocages et captures ensemble.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

// Le Cheval de la place 1 part de la case 17. Place 2 : 5 = case 19, 6 = case 20,
// 7 = case 21.

/** [case atteinte, trot] du Cheval, ou null s'il ne peut pas jouer cette face. */
$horse = function (int $face, array $allies, array $opponents = []): ?array {
    $table = (new Table([1 => [17, ...$allies]] + $opponents))->roll($face);

    if (!in_array(0, $table->movable(), true)) {
        return null;
    }

    $data = $table->move(0)->events[0]->data;

    return [$data['to'], $data['trot']];
};

$noAlly = [null, null, null];
$blockade21 = [2 => [7, 7, null, null]];

return [
    "Trot et capture : seule la case d'arrivée compte" => function (Checker $check): void {
        // Avec un 1 : il passe la case 18 (place 2 en 4) et finit sur la case 19.
        $table = (new Table([1 => [17, null, null, null], 2 => [4, null, 5, null]]))->roll(1)->move(0);
        $data = $table->events[0]->data;
        $check->same([19, true], [$data['to'], $data['trot']], 'trot');
        $check->same([['playerId' => 20, 'pawn' => 2]], $data['captured'], 'captures');
        $check->same([4, null, null, null], $table->pawns(2), 'joueur 2');
        $check->same([true, 1], [$data['extraRoll'], $table->activeSeat()], 'relance');
    },
    'Blocage sur la case en plus : il avance sans trotter' => function (Checker $check) use (
        $horse,
        $noAlly,
        $blockade21,
    ): void {
        $check->same([19, true], $horse(1, $noAlly, $blockade21), 'un 1 : le trot ne va pas si loin');
        $check->same([20, false], $horse(3, $noAlly, $blockade21), 'un 3 : avance normale');
        $check->same(null, $horse(4, $noAlly, $blockade21), "un 4 : refusé, même avec le saut (arrêt sur le blocage)");
        // Un 5 : l'avance normale est bloquée aussi. Seul le Saut d'obstacle passe le
        // blocage, et le trot reste prioritaire (voir powers-jump.php).
        $check->same([23, true], $horse(5, $noAlly, $blockade21), 'un 5 : saut avec trot');
    },
    'Deux alliés sur la case en plus : il avance sans trotter' => function (Checker $check) use (
        $horse,
        $blockade21,
    ): void {
        $check->same([20, false], $horse(3, [21, 21, null]), 'alliés en 21');
        $check->same([21, true], $horse(3, [20, 20, null]), 'alliés en 20 : le trot les dépasse');
        $check->same([21, true], $horse(3, [21, null, null]), 'un seul allié en 21 : il le rejoint');
        $check->same(null, $horse(3, [20, 20, null], $blockade21), 'les deux cases fermées');
    },
    "Trot impossible : l'avance normale peut capturer" => function (Checker $check) use ($blockade21): void {
        // Le Mage de la place 3 est sur la case 20 : 28 + 48 = 76, et 76 - 56 = 20.
        $table = new Table([1 => [17, null, null, null], 3 => [null, null, 48, null]] + $blockade21);
        $data = $table->roll(3)->move(0)->events[0]->data;
        $check->same([20, false], [$data['to'], $data['trot']], 'avance normale');
        $check->same([['playerId' => 30, 'pawn' => 2]], $data['captured'], 'captures');
    },
    "Trot refusé à l'entrée du couloir : il peut capturer juste devant" => function (Checker $check): void {
        // 51 avec un 3 : 54, et pas 55. Place 2 en 40 = case 54.
        $table = (new Table([1 => [51, null, null, null], 2 => [null, null, 40, null]]))->roll(3)->move(0);
        $data = $table->events[0]->data;
        $check->same([54, false], [$data['to'], $data['trot']], 'avance normale');
        $check->same([['playerId' => 20, 'pawn' => 2]], $data['captured'], 'captures');
    },
    "Blocage formé sur la case d'un Chevalier : il résiste, et peut repartir" => function (Checker $check): void {
        // Case 21 : le Chevalier de la place 1 et déjà un personnage de la place 2 ;
        // son deuxième arrive avec un 2.
        $table = new Table([1 => [null, 21, 17, null], 2 => [null, null, 7, 5]]);
        $table->roll(1)->move(2)->roll(2)->move(3);
        $check->same([['playerId' => 10, 'pawn' => 1]], $table->events[0]->data['resisted'], 'il reste');
        $check->same([null, null, 7, 7], $table->pawns(2), 'blocage formé');

        $table->roll(1)->roll(1)->roll(4);
        $check->same([1], $table->movable(), 'le Chevalier peut partir, le Mage est bloqué');
    },
    'Le déplacement proposé et le coup joué sont identiques' => function (Checker $check): void {
        $positions = [1 => [17, 15, 52, 30], 2 => [7, 7, 5, null], 3 => [null, 48, 22, null], 4 => [4, 8, 34, 12]];
        foreach (range(1, 6) as $face) {
            foreach ((new Table($positions))->roll($face)->state->moves() as $move) {
                $data = (new Table($positions))->roll($face)->move($move->pawn)->events[0]->data;
                $label = "personnage {$move->pawn} avec un $face";
                $check->same(get_object_vars($move), array_intersect_key($data, get_object_vars($move)), $label);
            }
        }
    },
];
