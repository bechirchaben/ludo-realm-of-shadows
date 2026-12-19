<?php

// Dé pipé (règle 19) et Lancer maudit (règle 21) : ce qu'ils font au lancer.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

/** Champs du lancer qui changent avec ces cartes. */
$rolled = fn (Table $table): array => array_intersect_key(
    $table->events[0]->data,
    array_flip(['face', 'extraRoll', 'sixesInARow', 'noMovePossible', 'loaded', 'cursed']),
);

return [
    'Dé pipé : la face choisie remplace celle du dé' => function (Checker $check) use ($rolled): void {
        $table = (new Table([1 => [5, null, null, null]], [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 4);
        $check->same(['card' => 'loadedDice', 'face' => 4], $table->events[0]->data, 'carte jouée, visible de tous');
        $check->same(4, $table->state->turn->loadedFace, 'face retenue');
        $table->roll(1);
        $check->same(
            ['face' => 4, 'extraRoll' => false, 'sixesInARow' => 0, 'noMovePossible' => false, 'loaded' => true, 'cursed' => false],
            $rolled($table),
            'lancer',
        );
        $check->same([null, 4, 'move'], [$table->state->turn->loadedFace, $table->state->turn->face, $table->step()], 'tour');
    },
    'Dé pipé 6 : sort de l\'écurie, sans relance et sans compter dans les 6 de suite' => function (Checker $check) use ($rolled): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 6)->roll(2);
        $check->same(
            ['face' => 6, 'extraRoll' => false, 'sixesInARow' => 0, 'noMovePossible' => false, 'loaded' => true, 'cursed' => false],
            $rolled($table),
            'lancer',
        );
        $table->move(0);
        $check->same([0, false], [$table->events[0]->data['to'], $table->events[0]->data['extraRoll']], 'sortie sans relance');
        $check->same(3, $table->activeSeat(), 'la main passe');
    },
    'Dé pipé 6 sans déplacement possible : la main passe' => function (Checker $check) use ($rolled): void {
        $table = (new Table([1 => [55, 58, 57, 60]], [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 6)->roll(6);
        $check->same([false, true], [$rolled($table)['extraRoll'], $rolled($table)['noMovePossible']], 'lancer');
        $check->same(3, $table->activeSeat(), 'place active');
    },
    'Dé pipé 6 : perce l\'armure du Chevalier' => function (Checker $check): void {
        // Chevalier de la place 3 en case 11 (progress 39).
        $table = (new Table([1 => [5, null, null, null], 3 => [null, 39, null, null]], [1, 3]))
            ->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 6)->roll(1)->move(0);
        $check->same([['playerId' => 30, 'pawn' => 1]], $table->events[0]->data['captured'], 'capturé');
        // La capture donne sa relance, et une carte.
        $check->same([true, ['moved', 'cardDrawn']], [$table->events[0]->data['extraRoll'], $table->eventTypes()], 'relance');
    },
    'Dé pipé 1, 3 ou 5 : le Cheval ne trotte pas, il avance du chiffre choisi' => function (Checker $check): void {
        foreach ([1, 3, 5] as $face) {
            $table = (new Table([1 => [5, null, null, null]], [1, 3]))->setCards([1 => ['loadedDice']]);
            $table->card('loadedDice', $face)->roll(2);
            $check->same(true, $table->state->turn->faceLoaded, "face $face retenue comme pipée");
            $preview = array_map(fn ($move) => [$move->to, $move->trot], $table->state->moves());
            $check->same([[5 + $face, false]], $preview, "aperçu, face $face");
            $table->move(0);
            $check->same([5 + $face, false], [$table->events[0]->data['to'], $table->events[0]->data['trot']], "face $face");
        }
    },
    'La même face tirée au dé : le Cheval trotte' => function (Checker $check): void {
        foreach ([1, 3, 5] as $face) {
            $table = (new Table([1 => [5, null, null, null]], [1, 3]))->roll($face);
            $check->same(false, $table->state->turn->faceLoaded, "face $face : vrai lancer");
            $table->move(0);
            $check->same([6 + $face, true], [$table->events[0]->data['to'], $table->events[0]->data['trot']], "face $face");
        }
    },
    'Dé pipé, capture, puis relance avec un vrai 3 : le trot revient' => function (Checker $check): void {
        // Mage de la place 3 en case 13 (progress 41) : le Cheval pipé à 3 le capture.
        $table = (new Table([1 => [10, null, null, null], 3 => [null, null, 41, null]], [1, 3]))
            ->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 3)->roll(6)->move(0);
        $data = $table->events[0]->data;
        $check->same([13, false, true], [$data['to'], $data['trot'], $data['extraRoll']], 'capture sans trot, relance');
        $check->same([1, 'roll', false], [$table->activeSeat(), $table->step(), $table->state->turn->faceLoaded], 'relance');
        $table->roll(3)->move(0);
        $check->same([17, true], [$table->events[0]->data['to'], $table->events[0]->data['trot']], 'vrai 3 : trot');
    },
    'Saut d\'obstacle + Dé pipé : le saut reste permis, le trot non' => function (Checker $check): void {
        // Blocage de la place 3 en case 12 (progress 40) ; le Cheval de la place 1 est en 10.
        $start = [1 => [10, null, null, null], 3 => [40, 40, null, null]];
        $horse = fn (Table $table): array => [
            $table->events[0]->data['to'],
            $table->events[0]->data['trot'],
            $table->events[0]->data['jump'],
        ];

        $table = (new Table($start, [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 3)->roll(5)->move(0);
        $check->same([13, false, true], $horse($table), 'Dé pipé 3 : saut sans trot');

        $table = (new Table($start, [1, 3]))->roll(3)->move(0);
        $check->same([14, true, true], $horse($table), 'vrai 3 : saut et trot');
    },
    'Dé pipé : deux alliés sur la case visée, le Cheval ne peut pas les dépasser' => function (Checker $check): void {
        // Chevalier et Mage en 13 : avec un vrai 3, le trot les dépasse (case 14).
        $table = (new Table([1 => [10, 13, 13, null]], [1, 3]))->roll(3);
        $check->same([0, 1, 2], $table->movable(), 'vrai 3 : le Cheval peut jouer');
        $table->move(0);
        $check->same([14, true], [$table->events[0]->data['to'], $table->events[0]->data['trot']], 'vrai 3 : trot');

        $table = (new Table([1 => [10, 13, 13, null]], [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 3)->roll(5);
        $check->same([1, 2], $table->movable(), 'Dé pipé 3 : pas le Cheval');
        $check->same(
            "Deux de vos personnages sont déjà sur cette case : un troisième ne peut pas s'y arrêter.",
            $table->refusal(0),
            'refus expliqué',
        );
    },
    'Dé pipé : annule le Lancer maudit' => function (Checker $check) use ($rolled): void {
        $table = (new Table([1 => [5, null, null, null]], [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->state->players[1]->cursed = true;
        $table->card('loadedDice', 6);
        $check->same(false, $table->state->players[1]->cursed, 'malédiction levée tout de suite');
        $table->roll(4);
        $check->same([6, true, false], [$rolled($table)['face'], $rolled($table)['loaded'], $rolled($table)['cursed']], 'lancer');
    },
    'Lancer maudit : 1, 2, 3 → 1 ; 4, 5 → 2 ; 6 → 3 sans relance' => function (Checker $check) use ($rolled): void {
        foreach ([1 => 1, 2 => 1, 3 => 1, 4 => 2, 5 => 2, 6 => 3] as $face => $expected) {
            $table = (new Table([3 => [5, null, null, null]], [1, 3]))->setCards([1 => ['cursedRoll']]);
            $table->card('cursedRoll', null, 3);
            $check->same([false, true], [$table->state->players[1]->cursed, $table->state->players[3]->cursed], 'maudit');
            // La place 1 n'a personne sur le circuit : avec un 2, la main passe.
            $table->roll(2)->roll($face);
            $check->same(
                ['face' => $expected, 'extraRoll' => false, 'sixesInARow' => 0, 'loaded' => false, 'cursed' => true],
                array_diff_key($rolled($table), ['noMovePossible' => true]),
                "face $face",
            );
            $check->same(false, $table->state->players[3]->cursed, 'malédiction utilisée');
        }
    },
    'Lancer maudit : seulement le premier lancer' => function (Checker $check) use ($rolled): void {
        $table = (new Table([3 => [5, null, null, null]], [1, 3]))->setCards([1 => ['cursedRoll']]);
        $table->card('cursedRoll', null, 3)->roll(2)->roll(4)->move(0)->roll(2)->roll(4);
        $check->same([4, false], [$rolled($table)['face'], $rolled($table)['cursed']], 'tour suivant normal');
    },
    'Lancer maudit : cibles refusées' => function (Checker $check): void {
        $table = (new Table([], [1, 2, 3, 4]))->setCards([1 => ['cursedRoll']]);
        $table->state->players[2]->rank = 1;
        $table->state->players[4]->cursed = true;
        $check->same('Le Lancer maudit vise un adversaire.', $table->cardRefusal('cursedRoll', null, 1), 'soi-même');
        $check->same(
            'Ce joueur a fini ou quitté la partie : il ne lancera plus le dé.',
            $table->cardRefusal('cursedRoll', null, 2),
            'joueur classé',
        );
        $check->same('Ce joueur est déjà maudit.', $table->cardRefusal('cursedRoll', null, 4), 'déjà maudit');
        $check->same("Le joueur visé n'existe pas.", $table->cardRefusal('cursedRoll', null, 9), 'inconnu');
        $table->leave(3);
        $check->same(
            'Ce joueur a fini ou quitté la partie : il ne lancera plus le dé.',
            $table->cardRefusal('cursedRoll', null, 3),
            'joueur parti',
        );
    },
    'Dé pipé : face hors de 1 à 6 refusée' => function (Checker $check): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['loadedDice']]);

        foreach ([0, 7, -1] as $face) {
            $check->same('Le Dé pipé donne une face de 1 à 6.', $table->cardRefusal('loadedDice', $face), "face $face");
        }
    },
];
