<?php

// Vol à la tire du Voleur (règle 23). Le Voleur est le personnage 3.
// Case commune = (14 × (place − 1) + progress) % 56.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

/** Voleur de la place 1 en case 10 ; place 3 en case 13 (progress 41), à 3 cases. */
$thiefTable = fn (array $thiefHand, array $victimHand, int $victimProgress = 41): Table => (new Table(
    [1 => [null, null, null, 10], 3 => [$victimProgress, null, null, null]],
    [1, 3],
))->setCards([1 => $thiefHand, 3 => $victimHand]);

return [
    'Le Voleur prend une carte au hasard à l\'adversaire' => function (Checker $check) use ($thiefTable): void {
        $table = $thiefTable(['loadedDice'], ['cursedRoll', 'forcePush']);
        $table->power('steal', 3, 3, 0);
        $event = $table->events[0];
        $stolen = $event->secret['stolen'];
        $check->true(in_array($stolen, ['cursedRoll', 'forcePush'], true), 'carte du volé');
        $check->same(['loadedDice', $stolen], $table->hand(1), 'main du Voleur');
        $check->same(array_values(array_diff(['cursedRoll', 'forcePush'], [$stolen])), $table->hand(3), 'main du volé');
        $check->same([10, 30], $event->readers, 'seuls le Voleur et le volé voient la carte');
        $check->same([
            'power' => 'steal', 'pawn' => 3, 'target' => ['playerId' => 30, 'pawn' => 0],
            'from' => 10, 'to' => 10, 'targetFrom' => 41, 'targetTo' => 41, 'captured' => [], 'resisted' => [],
        ], $event->data, 'données publiques');
        $check->same([true, 'roll', false], [$table->state->turn->powerUsed, $table->step(), $table->state->turn->hasRolled], 'tour');
    },
    'Le hasard choisit la carte volée' => function (Checker $check): void {
        $stolen = [];

        foreach (range(1, 30) as $seed) {
            $table = (new Table([1 => [null, null, null, 10], 3 => [41, null, null, null]], [1, 3], $seed))
                ->setCards([1 => [], 3 => ['cursedRoll', 'forcePush', 'loadedDice']]);
            $stolen[] = $table->power('steal', 3, 3, 0)->events[0]->secret['stolen'];
        }

        $check->same(3, count(array_unique($stolen)), 'chaque carte peut être volée');
    },
    'Portée : 4 cases permis, 5 refusé' => function (Checker $check) use ($thiefTable): void {
        // Case 14 (départ, protégé) et case 15 : on prend les cases 6 et 5, derrière le Voleur.
        $table = $thiefTable([], ['forcePush'], 34);
        $check->same([[3, 0, 10, 34]], $table->targets('steal'), 'case 6 : à 4 cases');
        $table = $thiefTable([], ['forcePush'], 33);
        $check->same([], $table->targets('steal'), 'case 5 : à 5 cases');
        $check->same(
            'Hors de portée : le Vol à la tire vise un adversaire à 4 cases ou moins.',
            $table->powerRefusal('steal', 3, 3, 0),
            'message',
        );
    },
    'Refusé : main du Voleur pleine, adversaire sans carte' => function (Checker $check) use ($thiefTable): void {
        $full = ['loadedDice', 'loadedDice', 'cursedRoll', 'forcePush'];
        $table = $thiefTable($full, ['doubleSprint']);
        $check->same([], $table->targets('steal'), 'main pleine : rien de proposé');
        $check->same('Votre main est pleine (4 cartes) : vous ne pouvez pas voler.', $table->powerRefusal('steal', 3, 3, 0), 'main pleine');

        $table = $thiefTable([], []);
        $check->same([], $table->targets('steal'), 'adversaire sans carte : rien de proposé');
        $check->same("Ce joueur n'a aucune carte à voler.", $table->powerRefusal('steal', 3, 3, 0), 'sans carte');
    },
    'Refusé : allié, case protégée, Protection arcanique, autre personnage' => function (Checker $check): void {
        // Place 3 : Cheval en case 9 (étoile, progress 37), Chevalier en case 12
        // (progress 40) protégé par le Mage en case 9 aussi.
        $table = (new Table([1 => [11, null, null, 10], 3 => [37, 40, 37, null]], [1, 3]))
            ->setCards([1 => [], 3 => ['forcePush']]);
        $check->same('Le Vol à la tire vise seulement un adversaire.', $table->powerRefusal('steal', 3, 1, 0), 'allié');
        $check->same(
            'Le personnage visé est sur une case protégée : les pouvoirs adverses ne peuvent pas le viser.',
            $table->powerRefusal('steal', 3, 3, 0),
            'case protégée',
        );
        $check->same(
            'Le personnage visé est protégé par la Protection arcanique de son Mage.',
            $table->powerRefusal('steal', 3, 3, 1),
            'Protection arcanique',
        );
        $check->same('Seul le Voleur peut utiliser le Vol à la tire.', $table->powerRefusal('steal', 0, 3, 1), 'Cheval');
    },
    'Un seul élément par adversaire volable ; tout personnage permis est accepté' => function (Checker $check): void {
        // Place 3 : deux personnages à portée (cases 12 et 13), un troisième hors de portée.
        $table = (new Table([1 => [null, null, null, 10], 3 => [40, 41, 20, null]], [1, 3]))
            ->setCards([1 => [], 3 => ['forcePush', 'cursedRoll']]);
        $check->same([[3, 0, 10, 40]], $table->targets('steal'), 'premier personnage à portée');
        $table->power('steal', 3, 3, 1);
        $check->same(['playerId' => 30, 'pawn' => 1], $table->events[0]->data['target'], 'second personnage accepté');
    },
    'Vol et carte dans le même tour' => function (Checker $check) use ($thiefTable): void {
        $table = $thiefTable([], ['loadedDice']);
        $table->power('steal', 3, 3, 0)->card('loadedDice', 5);
        $check->same([[], [], 5], [$table->hand(1), $table->hand(3), $table->state->turn->loadedFace], 'carte volée puis jouée');
    },
];
