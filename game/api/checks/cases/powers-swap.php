<?php

// Règle 14 : Échange téléporté du Mage (personnage 2) avec un personnage du circuit
// de 1 à 10 cases (GameRules::SWAP_RANGE). Chacun reste sur son propre parcours, entre 0 et 54.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

// Place 2 : progress + 14 = case. Place 3 : progress + 28. Place 4 : progress + 42 (moins 56).
$full = "L'échange mettrait un troisième personnage d'un même joueur sur une case.";

/** Message de refus de l'échange entre le Mage de la place 1 et ce personnage. */
$refusal = fn (array $positions, int $seat, int $pawn): string => (new Table($positions))->powerRefusal('swap', 2, $seat, $pawn);

return [
    "Avec un adversaire : chacun prend la place de l'autre, sans capture" => function (Checker $check): void {
        // Mage en 20 ; Cheval de la place 2 en 10 (case 24), Voleur de la place 3 en 52 (case 24).
        $table = new Table([1 => [null, null, 20, null], 2 => [10, null, null, null], 3 => [null, null, null, 52]]);
        $check->same([[2, 0, 24, 6], [3, 3, 24, 48]], $table->targets('swap'), 'cibles');
        $deadline = $table->state->turn->deadlineMs;

        $table->power('swap', 2, 2, 0);
        $check->same([
            'power' => 'swap', 'pawn' => 2, 'target' => ['playerId' => 20, 'pawn' => 0],
            'from' => 20, 'to' => 24, 'targetFrom' => 10, 'targetTo' => 6, 'captured' => [], 'resisted' => [],
        ], $table->events[0]->data, 'événement');
        $check->same([24, 6, 52], [$table->pawns(1)[2], $table->pawns(2)[0], $table->pawns(3)[3]], 'personne capturé');
        $check->same([1, 'roll', $deadline], [$table->activeSeat(), $table->step(), $table->state->turn->deadlineMs], 'tour');
    },
    'Avec un allié, même sur une case protégée ou protégé par le Mage' => function (Checker $check): void {
        $table = (new Table([1 => [null, null, 20, 23]]))->power('swap', 2, 1, 3);
        $check->same([null, null, 23, 20], $table->pawns(1), 'Voleur sur une étoile');
        // Mage sur l'étoile 23 : le Voleur en 25 est protégé, mais pas contre son propre Mage.
        $table = (new Table([1 => [null, null, 23, 25]]))->power('swap', 2, 1, 3);
        $check->same([null, null, 25, 23], $table->pawns(1), 'Voleur protégé');
    },
    'Portée : 10 cases au plus, en passant par-dessus les blocages' => function (Checker $check) use ($refusal): void {
        // Mage en 20 ; place 2 en 16 (case 30), 10 cases devant. Blocage de la place 3 en
        // 50 (case 22) entre les deux. Chacun bouge de 10 cases sur son parcours.
        $table = new Table([1 => [null, null, 20, null], 2 => [16, null, null, null], 3 => [50, 50, null, null]]);
        $check->same([2, 0, 30, 6], $table->targets('swap')[0], 'à 10 cases devant : permis');
        $table->power('swap', 2, 2, 0);
        $check->same([30, 6], [$table->pawns(1)[2], $table->pawns(2)[0]], 'échange par-dessus le blocage');

        // Place 4 en 24 (case 10), 10 cases derrière : elle passe de 24 à 34.
        $table = (new Table([1 => [null, null, 20, null], 4 => [24, null, null, null]]))->power('swap', 2, 4, 0);
        $check->same([10, 34], [$table->pawns(1)[2], $table->pawns(4)[0]], 'à 10 cases derrière : permis');

        $outOfRange = "Hors de portée : l'Échange téléporté vise un personnage à 10 cases ou moins.";
        $check->same($outOfRange, $refusal([1 => [null, null, 20, null], 2 => [17, null, null, null]], 2, 0), 'à 11 cases devant');
        $check->same($outOfRange, $refusal([1 => [null, null, 20, 31]], 1, 3), 'allié à 11 cases');
    },
    "Adversaire sur une case protégée ou protégé par son Mage : refusé" => function (Checker $check) use ($refusal): void {
        $check->same(
            'Le personnage visé est sur une case protégée : les pouvoirs adverses ne peuvent pas le viser.',
            $refusal([1 => [null, null, 20, null], 2 => [9, null, null, null]], 2, 0),
            'étoile 23',
        );
        // Mage de la place 2 sur l'étoile 23 (en 9) : son Cheval en 11 (case 25) est protégé.
        $check->same(
            'Le personnage visé est protégé par la Protection arcanique de son Mage.',
            $refusal([1 => [null, null, 20, null], 2 => [11, null, 9, null]], 2, 0),
            'Cheval protégé',
        );
    },
    'Jamais derrière une case de départ' => function (Checker $check) use ($refusal): void {
        // Place 4 en 12 = case 54 : 4 cases derrière le Mage en 2.
        $check->same(
            "L'échange ferait passer votre Mage derrière sa case de départ.",
            $refusal([1 => [null, null, 2, null], 4 => [12, null, null, null]], 4, 0),
            'Mage en 2',
        );
        // Place 2 en 2 = case 16 : le Mage en 12 l'enverrait en -2.
        $check->same(
            "L'échange ferait passer le personnage visé derrière sa case de départ.",
            $refusal([1 => [null, null, 12, null], 2 => [2, null, null, null]], 2, 0),
            'adversaire en 2',
        );
        // Tout juste : le Mage arrive sur sa case de départ (0).
        $table = (new Table([1 => [null, null, 4, 0]]))->power('swap', 2, 1, 3);
        $check->same([null, null, 0, 4], $table->pawns(1), 'Mage en 0');
    },
    'Jamais au-delà de la case 54' => function (Checker $check) use ($refusal): void {
        // Place 4 en 15 = case 1 : 5 cases devant le Mage en 52.
        $check->same(
            "L'échange ferait passer votre Mage au-delà de la case devant son couloir.",
            $refusal([1 => [null, null, 52, null], 4 => [15, null, null, null]], 4, 0),
            'Mage en 52',
        );
        // Place 2 en 52 = case 10 : le Mage en 14 l'enverrait en 56.
        $check->same(
            "L'échange ferait passer le personnage visé au-delà de la case devant son couloir.",
            $refusal([1 => [null, null, 14, null], 2 => [52, null, null, null]], 2, 0),
            'adversaire en 52',
        );
        // Tout juste : le Mage arrive en 54 ; la place 4 passe de 12 (case 54) à 8 (case 50).
        $table = (new Table([1 => [null, null, 50, null], 4 => [12, null, null, null]]))->power('swap', 2, 4, 0);
        $check->same([54, 8], [$table->pawns(1)[2], $table->pawns(4)[0]], 'Mage en 54');
    },
    "Jamais un troisième personnage d'un même joueur sur une case" => function (Checker $check) use (
        $refusal,
        $full,
    ): void {
        // Le Mage arriverait en case 24 avec le Cheval et le Chevalier.
        $check->same($full, $refusal([1 => [24, 24, 20, null], 2 => [10, null, null, null]], 2, 0), 'côté du Mage');
        // Le Voleur de la place 2 arriverait en case 20 avec deux alliés (en 6).
        $check->same($full, $refusal([1 => [null, null, 20, null], 2 => [6, 6, null, 10]], 2, 3), 'côté de la cible');
        // Partie ancienne : Cheval, Chevalier et Mage en 20. Le Voleur serait le troisième.
        $check->same($full, $refusal([1 => [20, 20, 20, 24]], 1, 3), 'pile de 3');
        // Avec un seul allié en 20, l'échange est permis : il en reste deux.
        $table = (new Table([1 => [null, 20, 20, 24]]))->power('swap', 2, 1, 3);
        $check->same([null, 20, 24, 20], $table->pawns(1), 'deux en 20');
    },
    'Sur la même case que le Mage (distance 0) : refusé, rien ne bougerait' => function (Checker $check): void {
        $same = "Ce personnage est sur la même case que votre Mage : l'échange ne changerait rien.";
        // Place 4 en 34 = case 20, comme le Mage ; le Voleur allié aussi en 20.
        $table = new Table([1 => [null, null, 20, 20], 4 => [34, null, null, null]]);
        $check->same([], $table->targets('swap'), 'aucune cible proposée');
        $check->same($same, $table->powerRefusal('swap', 2, 4, 0), 'adversaire sur la même case');
        $check->same($same, $table->powerRefusal('swap', 2, 1, 3), 'allié sur la même case');
        $check->same(false, $table->state->turn->powerUsed, 'pouvoir encore libre');
        // À 1 case, l'échange est permis.
        $table = (new Table([1 => [null, null, 20, 21]]))->power('swap', 2, 1, 3);
        $check->same([null, null, 21, 20], $table->pawns(1), 'à 1 case');
    },
];
