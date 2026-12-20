<?php

// Déplacements la nuit (règles 32, 33 et 36) : un blocage adverse ne bloque pas,
// capture surprise, Voleur plus rapide (sauf Dé pipé), et ce que chaque joueur
// reçoit de l'événement « moved » ou « trapTriggered ». Joueur de la place n :
// identifiant n × 10 ; case commune = (14 × (place − 1) + progress) % 56, donc pour la
// place 3 : case = (28 + progress) % 56. Écrit à la main, d'après docs/api.md.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\NightInvariants;
use Ludo\Checks\NightSetup;
use Ludo\Checks\Table;
use Ludo\Checks\TrapSetup;

/** Une table à deux (places 1 et 3), de nuit. */
$night = fn (array $pawns, array $seats = [1, 3]): Table => NightSetup::at(new Table($pawns, $seats));

/** [case atteinte, trot, Marche de l'ombre, saut] du dernier déplacement. */
$moved = fn (Table $table): array => array_values(array_intersect_key(
    $table->events[0]->data,
    array_flip(['to', 'trot', 'shadow', 'jump']),
));

return [
    'Capture surprise : l\'aperçu ne l\'annonce pas, le coup la fait' => function (Checker $check) use ($night): void {
        // Mage de la place 3 en case 13 (progress 41) ; Mage de la place 1 en 10.
        $table = $night([1 => [null, null, 10, null], 3 => [null, null, 41, null]])->roll(3);
        $preview = NightSetup::viewOf($table, 1)['turn']['moves'];
        $check->same([['pawn' => 2, 'to' => 13, 'bounced' => false, 'trot' => false, 'shadow' => false, 'jump' => false, 'captured' => []]], $preview, 'aperçu');
        $table->move(2);
        $data = $table->events[0]->data;
        $check->same([[['playerId' => 30, 'pawn' => 2]], true], [$data['captured'], $data['extraRoll']], 'capturé, relance');
        $check->same(['moved', 'cardDrawn'], $table->eventTypes(), 'et la carte de capture');
        $check->same([null, null, null, null], $table->pawns(3), 'à l\'écurie');
    },
    'Capture surprise : ce que reçoit chaque joueur' => function (Checker $check) use ($night): void {
        // Le Chevalier de la place 3 résiste (pas de 6), son Mage est capturé.
        $table = $night([1 => [null, null, 10, null], 3 => [null, 41, 41, null]])->roll(3);
        $before = $table->state;
        $table->move(2);
        $mover = $table->events[0]->dataFor(10);
        $victim = $table->events[0]->dataFor(30);
        $check->same([13, false, [['playerId' => 30, 'pawn' => 2]], []], [$mover['to'], $mover['hidden'], $mover['captured'], $mover['resisted']], 'celui qui joue');
        $check->same([
            'pawn' => null, 'from' => null, 'to' => null, 'bounced' => false, 'trot' => false, 'shadow' => false, 'jump' => false,
            'captured' => [['playerId' => 30, 'pawn' => 2]], 'resisted' => [['playerId' => 30, 'pawn' => 1]],
            'arrived' => false, 'extraRoll' => true, 'hidden' => true,
        ], $victim, 'le joueur capturé');
        (new NightInvariants($check))->events($before, $table);
    },
    'Pas de capture sur une case protégée, même la nuit' => function (Checker $check) use ($night): void {
        // Mage de la place 3 en case 14 (progress 42), une étoile.
        $table = $night([1 => [null, null, 10, null], 3 => [null, null, 42, null]])->roll(4)->move(2);
        $check->same([[], 42], [$table->events[0]->data['captured'], $table->pawns(3)[2]], 'personne capturé');
    },
    'Un blocage adverse ne bloque pas la nuit, et le Cheval ne saute pas' => function (Checker $check) use ($night, $moved): void {
        // Blocage de la place 3 en case 12 (progress 40).
        $pawns = [1 => [10, null, 11, null], 3 => [40, 40, null, null]];
        $day = (new Table($pawns, [1, 3]))->roll(3);
        $check->same("Un blocage adverse est sur le trajet : on ne peut ni le traverser, ni s'y arrêter.", $day->refusal(2), 'de jour');

        $table = $night($pawns)->roll(3)->move(2);
        $check->same(14, $table->pawns(1)[2], 'la nuit, il traverse');
        $table = $night($pawns)->roll(3)->move(0);
        $check->same([[14, true, false, false], false], [$moved($table), $table->state->turn?->powerUsed], 'Cheval : trot, sans saut');
        // S'arrêter sur le blocage (case non protégée) : le Cheval est capturé, le Chevalier résiste.
        $data = $night($pawns)->roll(1)->move(2)->events[0]->data;
        $check->same(
            [[['playerId' => 30, 'pawn' => 0]], [['playerId' => 30, 'pawn' => 1]], true],
            [$data['captured'], $data['resisted'], $data['extraRoll']],
            'arrêt sur le blocage',
        );
    },
    'La nuit : sortir malgré un blocage sur la case de départ, et un refus qui ne le cite pas' => function (Checker $check) use ($night): void {
        // Blocage de la place 3 sur le départ de la place 1 (case 0 = progress 28).
        $table = $night([1 => [null, null, null, null], 3 => [28, 28, null, null]])->roll(6);
        $check->same([0, 1, 2, 3], $table->movable(), 'sortie permise');
        $table->move(0);
        $check->same([0, [], [28, 28, null, null]], [$table->pawns(1)[0], $table->events[0]->data['captured'], $table->pawns(3)], 'case protégée : personne capturé');
        // Deux alliés en 13 et un blocage adverse en 12 : le refus ne parle que des alliés.
        $table = $night([1 => [13, 13, 10, null], 3 => [40, 40, null, null]])->roll(3);
        $check->same("Deux de vos personnages sont déjà sur cette case : un troisième ne peut pas s'y arrêter.", $table->refusal(2), 'refus');
    },
    'Voleur la nuit : 2 cases de plus, pas avec un Dé pipé' => function (Checker $check) use ($night, $moved): void {
        $check->same([13, false, false, false], $moved((new Table([1 => [null, null, null, 10]], [1, 3]))->roll(3)->move(3)), 'de jour');
        $check->same([15, false, true, false], $moved($night([1 => [null, null, null, 10]])->roll(3)->move(3)), 'la nuit');
        $table = $night([1 => [null, null, null, 10]])->setCards([1 => ['loadedDice']]);
        $check->same([13, false, false, false], $moved($table->card('loadedDice', 3)->roll(5)->move(3)), 'Dé pipé');
        $check->same([54, false, true, false], $moved($night([1 => [null, null, null, 49]])->roll(3)->move(3)), 'jusqu\'à 54');
        $check->same([53, false, false, false], $moved($night([1 => [null, null, null, 50]])->roll(3)->move(3)), 'au-delà de 54 : la face');
        $check->same([0, false, false, false], $moved($night([1 => [null, null, null, null]])->roll(6)->move(3)), 'sortie de l\'écurie');
        // Deux alliés sur la case des 2 en plus : il avance de la face.
        $check->same([13, false, false, false], $moved($night([1 => [15, 15, null, 10]])->roll(3)->move(3)), 'case pleine');
    },
    'Voleur la nuit : la face reste celle du dé (armure, relance)' => function (Checker $check) use ($night): void {
        // Chevalier de la place 3 en case 18 (progress 46) : le Voleur y arrive avec un 6 (10 + 6 + 2).
        $table = $night([1 => [null, null, null, 10], 3 => [null, 46, null, null]])->roll(6)->move(3);
        $check->same([18, [['playerId' => 30, 'pawn' => 1]], true], [$table->pawns(1)[3], $table->events[0]->data['captured'], $table->events[0]->data['extraRoll']], 'un 6 perce l\'armure');
        // Avec un 5 (10 + 5 + 2 = 17), pas de relance ; Chevalier en case 17 (progress 45) : il résiste.
        $table = $night([1 => [null, null, null, 10], 3 => [null, 45, null, null]])->roll(5)->move(3);
        $check->same([[], [['playerId' => 30, 'pawn' => 1]], false], [$table->events[0]->data['captured'], $table->events[0]->data['resisted'], $table->events[0]->data['extraRoll']], 'un 5 ne perce pas');
    },
    'Arrivée la nuit : visible de tous' => function (Checker $check) use ($night): void {
        $table = $night([1 => [null, null, 59, null]])->roll(6)->move(2);
        $check->same(
            ['pawn' => 2, 'from' => null, 'to' => 60, 'arrived' => true, 'hidden' => true],
            array_intersect_key($table->events[0]->dataFor(30), array_flip(['pawn', 'from', 'to', 'arrived', 'hidden'])),
            'l\'autre joueur',
        );
    },
    'Piège la nuit : le poseur et la victime voient tout, les autres non' => function (Checker $check) use ($night): void {
        $table = TrapSetup::place($night([1 => [null, 10, null, null]], [1, 2, 3]), [[3, 'pitTrap', 16]])->roll(6)->move(1);
        $trap = $table->events[1];
        $check->same('trapTriggered', $trap->type->value, 'piège');
        $full = ['ownerId' => 30, 'card' => 'pitTrap', 'square' => 16, 'pawn' => 1, 'from' => 16, 'to' => 16, 'turnLost' => true];
        $check->same($full + ['hidden' => false], $trap->dataFor(10), 'la victime');
        $check->same($full + ['hidden' => false], $trap->dataFor(30), 'le poseur');
        $hidden = array_replace($full, ['square' => null, 'pawn' => null, 'from' => null, 'to' => null]);
        $check->same($hidden + ['hidden' => true], $trap->dataFor(20), 'un autre joueur');
        $check->same($hidden + ['hidden' => true], $trap->dataFor(-1), 'hors partie');
    },
];
