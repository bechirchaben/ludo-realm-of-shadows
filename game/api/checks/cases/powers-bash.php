<?php

// Règle 13 : Coup de bouclier du Chevalier (personnage 1). L'adversaire visé, à
// distance 1, recule de 3 cases sur son propre parcours, sans passer derrière sa
// case de départ, et capture comme un déplacement fait sans 6.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

// Place 2 : progress + 14 = case. Place 3 : progress + 28. Place 4 : progress + 42 (moins 56).

return [
    'Il recule de 3 cases, le Chevalier ne bouge pas' => function (Checker $check): void {
        // Chevalier en 20 ; place 2 en 7 (case 21, devant) et place 4 en 33 (case 19, derrière).
        $table = new Table([1 => [null, 20, null, null], 2 => [7, null, null, null], 4 => [33, null, null, null]]);
        $check->same([[2, 0, 20, 4], [4, 0, 20, 30]], $table->targets('shieldBash'), 'cibles devant et derrière');

        $table->power('shieldBash', 1, 2, 0);
        $check->same(['powerUsed'], $table->eventTypes(), 'événements');
        $check->same(10, $table->events[0]->playerId, 'joueur');
        $check->same([
            'power' => 'shieldBash', 'pawn' => 1, 'target' => ['playerId' => 20, 'pawn' => 0],
            'from' => 20, 'to' => 20, 'targetFrom' => 7, 'targetTo' => 4, 'captured' => [], 'resisted' => [],
        ], $table->events[0]->data, 'événement');
        $check->same([[null, 20, null, null], [4, null, null, null]], [$table->pawns(1), $table->pawns(2)], 'positions');
    },
    "Jamais derrière sa case de départ : il s'arrête sur 0" => function (Checker $check): void {
        foreach ([1 => 0, 2 => 0, 3 => 0, 4 => 1] as $from => $to) {
            // Le Chevalier est juste devant la cible ; un allié attend sur la case 14.
            $table = new Table([1 => [14, 15 + $from, null, null], 2 => [$from, null, null, null]]);
            $table->power('shieldBash', 1, 2, 0);
            $check->same($to, $table->pawns(2)[0], "depuis $from");
            // Case 14 : départ de la place 2, case protégée, personne n'est capturé.
            $check->same([14, []], [$table->pawns(1)[0], $table->events[0]->data['captured']], "allié en 14, depuis $from");
        }
    },
    'Cible refusée : case protégée, mauvaise distance, allié' => function (Checker $check): void {
        $safe = 'Le personnage visé est sur une case protégée : les pouvoirs adverses ne peuvent pas le viser.';
        $range = 'Hors de portée : le Coup de bouclier vise un adversaire sur une case voisine, devant ou derrière.';
        $cases = [
            'étoile (case 23)' => [22, 9, $safe],
            'départ de la place 2 (case 14)' => [13, 0, $safe],
            'même case' => [21, 7, $range],
            'à 2 cases' => [19, 7, $range],
            'loin' => [40, 7, $range],
        ];
        foreach ($cases as $label => [$knight, $target, $message]) {
            $table = new Table([1 => [null, $knight, null, null], 2 => [$target, null, null, null]]);
            $check->same($message, $table->powerRefusal('shieldBash', 1, 2, 0), $label);
            $check->same([], $table->targets('shieldBash'), "$label : rien de proposé");
        }
        $table = new Table([1 => [21, 20, null, null]]);
        $check->same('Le Coup de bouclier vise seulement un adversaire.', $table->powerRefusal('shieldBash', 1, 1, 0), 'allié');
    },
    'Cible protégée par la Protection arcanique de son Mage : refusée' => function (Checker $check): void {
        // Mage de la place 2 en 9 (étoile, case 23) : son Cheval (case 25) est protégé,
        // pas son Voleur (case 27, à 4 cases du Mage).
        $table = new Table([1 => [null, 26, null, null], 2 => [11, null, 9, 13]]);
        $check->same(
            'Le personnage visé est protégé par la Protection arcanique de son Mage.',
            $table->powerRefusal('shieldBash', 1, 2, 0),
            'Cheval protégé',
        );
        $check->same([[2, 3, 26, 10]], $table->targets('shieldBash'), 'seul le Voleur peut être visé');
    },
    "Capture sur la case d'arrivée comme sans 6 ; aucune relance" => function (Checker $check): void {
        // Case 18 : Cheval de la place 1 (en 18), Voleur de la place 3 (en 46),
        // Chevalier de la place 4 (en 32), et un allié du repoussé (Mage de la place 2 en 4).
        $table = new Table([
            1 => [18, 20, null, null],
            2 => [7, null, 4, null],
            3 => [null, null, null, 46],
            4 => [null, 32, null, null],
        ]);
        $captured = [['playerId' => 10, 'pawn' => 0], ['playerId' => 30, 'pawn' => 3]];
        $resisted = [['playerId' => 40, 'pawn' => 1]];
        $check->same($captured, $table->state->powers()[0]->targets[0]->captured, 'captures annoncées');

        $table->power('shieldBash', 1, 2, 0);
        $data = $table->events[0]->data;
        $check->same([$captured, $resisted], [$data['captured'], $data['resisted']], 'captures et armure');
        $check->same(
            [[null, 20, null, null], [4, null, 4, null], [null, null, null, null], [null, 32, null, null]],
            [$table->pawns(1), $table->pawns(2), $table->pawns(3), $table->pawns(4)],
            'positions',
        );

        // Pas de relance : après son lancer, le joueur joue une fois et la main passe.
        $turn = $table->state->turn;
        $check->same([1, 'roll', 0, false], [$turn->seat, $table->step(), $turn->sixesInARow, $turn->hasRolled], 'tour');
        $table->roll(2)->move(1);
        $check->same(2, $table->activeSeat(), 'la main passe après le déplacement');
    },
    'Les alliés du repoussé restent : pile de 3 possible' => function (Checker $check): void {
        $table = new Table([1 => [null, 20, null, null], 2 => [4, null, 4, 7]]);
        $table->power('shieldBash', 1, 2, 3);
        $check->same([0, 2, 3], $table->state->players[2]->pawnsOnSquare(18), 'trois personnages en case 18');
        $check->same([], $table->events[0]->data['captured'], 'aucune capture');
    },
    'Il passe par-dessus tout, et capture les deux personnages d’un blocage' => function (Checker $check): void {
        // Blocage de la place 3 en 47 (case 19) sur le chemin ; deux personnages de la
        // place 4 en 32 (case 18), Cheval et Mage : ils sont capturés ensemble.
        $table = new Table([
            1 => [null, 20, null, null],
            2 => [7, null, null, null],
            3 => [47, null, 47, null],
            4 => [32, null, 32, null],
        ]);
        $table->power('shieldBash', 1, 2, 0);
        $check->same(4, $table->pawns(2)[0], 'position');
        $check->same(
            [['playerId' => 40, 'pawn' => 0], ['playerId' => 40, 'pawn' => 2]],
            $table->events[0]->data['captured'],
            'blocage capturé',
        );
    },
];
