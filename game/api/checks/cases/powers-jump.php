<?php

// Règle 12 : Saut d'obstacle du Cheval (personnage 0). Il passe le premier blocage
// adverse de son trajet quand il ne peut pas jouer autrement, et cela utilise le
// pouvoir du tour.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

// Blocages de la place 2 : 6 = case 20, 7 = case 21. Place 3 : 50 = case 22.
$blockade20 = [2 => [6, 6, null, null]];
$noAlly = [null, null, null];
$onPath = "Un blocage adverse est sur le trajet : on ne peut ni le traverser, ni s'y arrêter.";

/** Déplacement proposé au Cheval de la place 1 : [case atteinte, trot, saut], ou null. */
$horse = function (int $from, int $face, array $opponents, array $allies = [null, null, null]): ?array {
    $table = (new Table([1 => [$from, ...$allies]] + $opponents))->roll($face);

    foreach ($table->state->moves() as $move) {
        if ($move->pawn === 0) {
            return [$move->to, $move->trot, $move->jump];
        }
    }

    return null;
};

return [
    'Un blocage sur le trajet : il saute par-dessus, trot compris' => function (Checker $check) use (
        $horse,
        $blockade20,
    ): void {
        $check->same([21, false, true], $horse(17, 4, $blockade20), 'un 4');
        $check->same([21, true, true], $horse(17, 3, $blockade20), 'un 3 : saut et trot');
        $check->same([23, true, true], $horse(17, 5, $blockade20), 'un 5 : saut et trot');
        $check->same([23, false, true], $horse(17, 6, $blockade20), 'un 6');
        // Juste devant le blocage, le trot d'un 1 lui fait passer la case 20.
        $check->same([21, true, true], $horse(19, 1, $blockade20), 'un 1 depuis 19');
        // Partie ancienne : une pile de 3 reste un seul blocage.
        $check->same([21, false, true], $horse(17, 4, [2 => [6, 6, 6, null]]), 'pile de 3');
    },
    "Jamais proposé quand il peut jouer sans sauter" => function (Checker $check) use ($horse, $blockade20): void {
        $check->same([19, false, false], $horse(17, 2, $blockade20), 'un 2 : avant le blocage');
        $check->same([19, true, false], $horse(17, 1, $blockade20), 'un 1 : trot avant le blocage');
        // Blocage en 21 : le trot y finirait, mais l'avance normale (20) est libre.
        $check->same([20, false, false], $horse(17, 3, [2 => [7, 7, null, null]]), 'un 3 : avance normale');
    },
    "Il ne peut pas s'arrêter sur le blocage" => function (Checker $check) use ($horse, $blockade20): void {
        $check->same(null, $horse(16, 4, $blockade20), 'un 4 depuis 16');
        $check->same(null, $horse(18, 2, $blockade20), 'un 2 depuis 18');
    },
    "Un deuxième blocage l'arrête, même en reculant sur le même" => function (Checker $check) use (
        $horse,
        $blockade20,
        $onPath,
    ): void {
        $twoBlockades = $blockade20 + [3 => [50, 50, null, null]];
        $check->same(null, $horse(17, 6, $twoBlockades), 'deux blocages : 20 et 22');
        $check->same([21, false, true], $horse(17, 4, $twoBlockades), 'le second est trop loin');
        $table = (new Table([1 => [17, null, null, 30]] + $twoBlockades))->roll(6);
        $check->same($onPath, $table->refusal(0), 'message');

        // Depuis 52 avec un 6 : 53, 54, puis recul par 53, 52, 51 jusqu'à 50.
        $check->same(null, $horse(52, 6, [2 => [39, 39, null, null]]), 'blocage en 53, passé deux fois');
        $check->same([50, false, true], $horse(52, 6, [2 => [37, 37, null, null]]), 'blocage en 51 (étoile)');
    },
    "Ni pour sortir de l'écurie, ni pour un autre personnage, ni vers une case pleine" => function (
        Checker $check,
    ) use ($horse, $blockade20, $noAlly): void {
        // Place 2 en 42 : case 0, le départ de la place 1.
        $table = (new Table([2 => [42, 42, null, null]]))->roll(6);
        $check->true($table->events[0]->data['noMovePossible'], 'aucune sortie');

        $table = (new Table([1 => [null, 17, null, 30]] + $blockade20))->roll(4);
        $check->same([3], $table->movable(), 'le Chevalier ne saute pas');

        $check->same(null, $horse(17, 4, $blockade20, [21, 21, null]), 'deux alliés sur la case 21');
        $check->same([21, false, true], $horse(17, 4, $blockade20, [21, null, null]), 'un seul allié');
        $check->same([21, false, true], $horse(17, 4, $blockade20, $noAlly), 'aucun allié');
    },
    'Le saut capture comme un déplacement, et relance après une capture' => function (Checker $check) use (
        $blockade20,
    ): void {
        // Case 21 : le Cheval de la place 3 (en 49) est capturé, le Chevalier de la
        // place 4 (en 35) résiste (un 4).
        $opponents = [3 => [49, null, null, null], 4 => [null, 35, null, null]];
        $table = (new Table([1 => [17, null, null, null]] + $blockade20 + $opponents))->roll(4);
        $check->same([0], $table->movable(), 'seul le Cheval peut jouer');
        $preview = get_object_vars($table->state->moves()[0]);
        $data = $table->move(0)->events[0]->data;
        $check->same($preview, array_intersect_key($data, $preview), 'coup joué = aperçu');
        $check->same(
            [21, true, false, [['playerId' => 30, 'pawn' => 0]], [['playerId' => 40, 'pawn' => 1]], true],
            [$data['to'], $data['jump'], $data['trot'], $data['captured'], $data['resisted'], $data['extraRoll']],
            'événement',
        );
        $check->same([1, 'roll', true], [$table->activeSeat(), $table->step(), $table->state->turn->powerUsed], 'relance');
    },
    'Le saut utilise le pouvoir du tour : pas de second saut après une relance' => function (
        Checker $check,
    ) use ($blockade20, $onPath): void {
        // Place 3 en 54 = case 26, un second blocage plus loin.
        $table = new Table([1 => [17, null, null, 40]] + $blockade20 + [3 => [54, 54, null, null]]);
        $table->roll(6)->move(0);
        $jumped = [$table->pawns(1)[0], $table->events[0]->data['jump'], $table->state->turn->powerUsed];
        $check->same([23, true, true], $jumped, 'premier saut');
        $table->roll(4);
        $check->same([3], $table->movable(), 'le Cheval ne peut plus sauter');
        $check->same($onPath, $table->refusal(0), 'message');
        $table->move(3);
        $check->same([2, false], [$table->activeSeat(), $table->state->turn->powerUsed], 'tour suivant : pouvoir libre');
    },
    "Pouvoir déjà utilisé avant le lancer : pas de saut" => function (Checker $check) use ($blockade20): void {
        $table = new Table([1 => [17, null, 40, 42]] + $blockade20);
        $table->power('swap', 2, 1, 3)->roll(4);
        $check->same([2, 3], $table->movable(), 'le Cheval ne peut pas jouer');

        $free = (new Table([1 => [17, null, 40, 42]] + $blockade20))->roll(4);
        $check->same([0, 2, 3], $free->movable(), 'sans pouvoir utilisé : il saute');
    },
];
