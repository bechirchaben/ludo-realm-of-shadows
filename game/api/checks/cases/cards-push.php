<?php

// Poussée de force (règle 22) : recul de 2 cases, avec la règle du Coup de bouclier.
// Case commune = (14 × (place − 1) + progress) % 56.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

/** Partie où la place 1 n'a qu'une Poussée de force en main. */
$pusher = fn (array $pawns, array $seats = [1, 3]): Table => (new Table($pawns, $seats))->setCards([1 => ['forcePush']]);

return [
    'N\'importe quelle distance : l\'adversaire recule de 2 cases' => function (Checker $check) use ($pusher): void {
        // Place 1 toute à l'écurie ; place 3 en case 45 (progress 17).
        $table = $pusher([3 => [17, null, null, null]]);
        $table->card('forcePush', null, 3, 0);
        $check->same([
            'card' => 'forcePush',
            'target' => ['playerId' => 30, 'pawn' => 0],
            'targetFrom' => 17,
            'targetTo' => 15,
            'captured' => [],
            'resisted' => [],
        ], $table->events[0]->data, 'carte jouée');
        $check->same([15, null, null, null], $table->pawns(3), 'positions');
        // Aucune relance : on lance toujours le dé, avant le premier lancer.
        $check->same([1, 'roll', false], [$table->activeSeat(), $table->step(), $table->state->turn->hasRolled], 'tour');
    },
    'Jamais derrière sa case de départ' => function (Checker $check) use ($pusher): void {
        $table = $pusher([3 => [1, null, null, null]]);
        $table->card('forcePush', null, 3, 0);
        $check->same(0, $table->pawns(3)[0], 'arrêté sur sa case de départ');
    },
    'Capture sur la case d\'arrivée, Chevaliers protégés par leur armure' => function (Checker $check) use ($pusher): void {
        // Case 20 : place 1 (progress 20, Cheval et Chevalier), place 2 (progress 6).
        // La place 3 est en case 22 (progress 50) : repoussée en case 20.
        $table = $pusher([1 => [20, 20, null, null], 2 => [6, null, null, null], 3 => [50, null, null, null]], [1, 2, 3]);
        $table->card('forcePush', null, 3, 0);
        $check->same([['playerId' => 10, 'pawn' => 0], ['playerId' => 20, 'pawn' => 0]], $table->events[0]->data['captured'], 'capturés');
        $check->same([['playerId' => 10, 'pawn' => 1]], $table->events[0]->data['resisted'], 'armure');
        $check->same([[null, 20, null, null], [null, null, null, null], [48, null, null, null]], [
            $table->pawns(1), $table->pawns(2), $table->pawns(3),
        ], 'positions');
        $check->same(['cardPlayed'], $table->eventTypes(), 'pas de carte en plus');
    },
    'Arrivée sur une case protégée : personne n\'est capturé' => function (Checker $check) use ($pusher): void {
        // Case 9 (étoile) : place 1 en progress 9 ; place 3 en case 11 (progress 39).
        $table = $pusher([1 => [9, null, null, null], 3 => [39, null, null, null]]);
        $table->card('forcePush', null, 3, 0);
        $check->same([[], []], [$table->events[0]->data['captured'], $table->events[0]->data['resisted']], 'personne');
        $check->same([9, 37], [$table->pawns(1)[0], $table->pawns(3)[0]], 'positions');
    },
    'Refusée : case protégée, Protection arcanique, allié, hors du circuit' => function (Checker $check) use ($pusher): void {
        // Place 3 : Cheval en case 37 (étoile, progress 9), Chevalier en case 45
        // (progress 17) protégé par le Mage en case 42 (étoile, progress 14),
        // Voleur dans le couloir.
        $table = $pusher([1 => [5, null, null, null], 3 => [9, 17, 14, 56]]);
        $check->same(
            'Le personnage visé est sur une case protégée : les cartes adverses ne peuvent pas le viser.',
            $table->cardRefusal('forcePush', null, 3, 0),
            'case protégée',
        );
        $check->same(
            'Le personnage visé est protégé par la Protection arcanique de son Mage.',
            $table->cardRefusal('forcePush', null, 3, 1),
            'Protection arcanique',
        );
        $check->same('La Poussée de force vise un personnage adverse.', $table->cardRefusal('forcePush', null, 1, 0), 'allié');
        $check->same(
            "Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée).",
            $table->cardRefusal('forcePush', null, 3, 3),
            'couloir',
        );
        $check->same("Le personnage visé n'existe pas.", $table->cardRefusal('forcePush', null, 2, 0), 'place vide');
        $check->same([], $table->state->cards(), 'aucune cible proposée');
    },
    'Cibles proposées : tous les adversaires permis, par place puis par personnage' => function (Checker $check) use ($pusher): void {
        $table = $pusher([2 => [20, null, 3, null], 3 => [40, 30, null, null]], [1, 2, 3]);
        $targets = array_map(
            fn ($target) => [intdiv($target->playerId, 10), $target->pawn, $target->push->targetTo],
            $table->state->cards()[0]->targets,
        );
        $check->same([[2, 0, 18], [2, 2, 1], [3, 0, 38], [3, 1, 28]], $targets, 'cibles');
    },
];
