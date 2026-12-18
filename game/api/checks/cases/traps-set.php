<?php

// Poser un piège (règles 24 à 26) : cases permises, refus, secret, carte qui quitte
// la main pour le plateau. Partie à 2 : place 1 (joueur 10) et place 3 (joueur 30).
// Case commune = (14 × (place − 1) + progress) % 56 : place 3 en progress 5 → case 33.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Checks\TrapInvariants;
use Ludo\Checks\TrapSetup;
use Ludo\Game\GameRecord;
use Ludo\Game\GameView;
use Ludo\Rules\RuleException;
use Ludo\Rules\Traps\TrapPlacement;

/** Cases proposées pour ce piège dans turn.cards, ou null s'il n'est pas proposé. */
$offered = function (Table $table, string $card): ?array {
    foreach ($table->state->cards() as $option) {
        if ($option->card->value === $card) {
            return $option->squares;
        }
    }

    return null;
};

$safe = [0, 9, 14, 23, 28, 37, 42, 51];

return [
    'Pose permise : la carte quitte la main pour le plateau, en secret' => function (Checker $check) use ($offered, $safe): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['loadedDice', 'pitTrap'], 3 => []], [], []);
        // Personne sur le circuit : toutes les cases sauf les 8 protégées.
        $check->same(array_values(array_diff(range(0, 55), $safe)), $offered($table, 'pitTrap'), 'cases proposées');
        $deadline = $table->state->turn->deadlineMs;

        $table->card('pitTrap', square: 17);
        $event = $table->events[0];
        $check->same(['trapSet'], $table->eventTypes(), 'événement');
        $check->same([10, [], ['card' => 'pitTrap', 'square' => 17], [10]], [
            $event->playerId, $event->data, $event->secret, $event->readers,
        ], 'sorte et case pour le poseur seul');
        $check->same([['loadedDice'], [], []], [$table->hand(1), $table->state->discard, $table->state->deck], 'ni défausse ni paquet');
        $check->same([[1, 'pitTrap', 17]], TrapSetup::of($table), 'piège posé');
        $turn = $table->state->turn;
        $check->same(['roll', false, true, $deadline], [$turn->step->value, $turn->hasRolled, $turn->cardPlayed, $turn->deadlineMs], 'tour');
    },
    'Pose refusée : case inconnue, protégée, occupée, ou déjà piégée par soi' => function (Checker $check) use ($offered): void {
        // Place 1 : Cheval en 5 (case 5). Place 3 : Cheval en 5 (case 33).
        $table = (new Table([1 => [5, null, null, null], 3 => [5, null, null, null]], [1, 3]))
            ->setCards([1 => ['spikeTrap']]);
        TrapSetup::place($table, [[1, 'pitTrap', 20]]);
        $squares = $offered($table, 'spikeTrap');
        $check->same([false, false, false, false], array_map(fn ($s) => in_array($s, $squares, true), [5, 33, 20, 9]), 'non proposées');
        $check->same(45, count($squares), '56 − 8 protégées − 2 occupées − 1 piège à soi');

        $unknown = "Cette case n'existe pas : choisissez une case du circuit (0 à 55).";
        $cases = [
            -1 => $unknown,
            56 => $unknown,
            9 => 'Un piège ne se pose pas sur une case protégée (départ ou étoile).',
            0 => 'Un piège ne se pose pas sur une case protégée (départ ou étoile).',
            5 => 'Un piège se pose sur une case vide : un personnage est sur cette case.',
            33 => 'Un piège se pose sur une case vide : un personnage est sur cette case.',
            20 => 'Vous avez déjà un piège sur cette case.',
        ];

        foreach ($cases as $square => $message) {
            $check->same($message, $table->cardRefusal('spikeTrap', square: $square), "case $square");
        }
    },
    "Piège d'un autre sur la case : refusé, rien n'est enregistré, on réessaie ailleurs" => function (Checker $check) use ($offered): void {
        $table = (new Table([3 => [5, null, null, null]], [1, 3]))->setCards([1 => ['spikeTrap', 'pitTrap']]);
        // Place 3 : un piège caché en case 20, et un autre sous son Cheval (case 33).
        TrapSetup::place($table, [[3, 'pitTrap', 20], [3, 'spikeTrap', 33]]);
        $check->true(in_array(20, $offered($table, 'spikeTrap'), true), 'la case 20 reste proposée : rien ne trahit le piège');
        $check->same(TrapPlacement::HIDDEN_TRAP, $table->cardRefusal('spikeTrap', square: 20), 'refus de la règle 25');
        $check->same('Un piège est déjà caché sur cette case.', TrapPlacement::HIDDEN_TRAP, 'message du contrat');
        // Case occupée ET piégée : le refus parle du personnage, pas du piège.
        $occupied = $table->cardRefusal('spikeTrap', square: 33);
        $check->same('Un piège se pose sur une case vide : un personnage est sur cette case.', $occupied, 'case occupée');

        $table->card('spikeTrap', square: 21);
        $check->same([[3, 'pitTrap', 20], [3, 'spikeTrap', 33], [1, 'spikeTrap', 21]], TrapSetup::of($table), 'posé ailleurs');
    },
    'Une carte par tour, avant le premier lancer, et seulement si on l\'a en main' => function (Checker $check): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['spikeTrap']]);
        $check->same("Vous n'avez pas cette carte en main.", $table->cardRefusal('pitTrap', square: 3), 'pas en main');

        $table = (new Table([], [1, 3]))->setCards([1 => ['pitTrap', 'spikeTrap'], 3 => []]);
        $table->card('pitTrap', square: 3);
        $check->same('Vous avez déjà joué une carte pendant ce tour.', $table->cardRefusal('spikeTrap', square: 4), 'deuxième carte');

        $table = (new Table([], [1, 3]))->setCards([1 => ['pitTrap']]);
        $table->roll(6);
        $message = $table->cardRefusal('pitTrap', null, null, null, RuleException::WRONG_STEP, 3);
        $check->same('Une carte se joue avant le premier lancer du tour.', $message, 'après le lancer : WRONG_STEP');
    },
    'Les 15 cartes sont toujours là : paquet, défausse, mains et pièges posés' => function (Checker $check): void {
        $table = new Table([], [1, 3]);
        $table->setCards([1 => ['pitTrap', ...array_slice($table->hand(1), 1)]]);
        $check->same(15, $table->cardTotal(), 'avant');
        $table->card('pitTrap', square: 30);
        $check->same([15, 1], [$table->cardTotal(), count($table->state->traps)], 'après la pose');
    },
    'Fuite : la vue des autres ne dit rien des pièges, ni dans turn.cards' => function (Checker $check) use ($offered): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['spikeTrap'], 3 => ['pitTrap']]);
        $table->card('spikeTrap', square: 40);
        $table->roll(1);
        // Tour de la place 3 : la case 40 lui est proposée comme les autres.
        $check->same(3, $table->activeSeat(), 'tour de la place 3');
        $check->true(in_array(40, $offered($table, 'pitTrap'), true), 'case 40 proposée à la place 3');

        $view = new GameView();
        $record = new GameRecord(1, 'ESSAI', 1, $table->state, null);
        $check->same([['card' => 'spikeTrap', 'square' => 40]], $view->build($record, 10, 0)['traps'], 'le poseur voit son piège');
        $check->same([], $view->build($record, 30, 0)['traps'], "l'autre ne voit rien");
        (new TrapInvariants($check))->noLeak($table->state);
    },
];
