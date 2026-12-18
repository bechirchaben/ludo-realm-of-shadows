<?php

// Jouer une carte (règle 18) : quand, combien, ce qui est proposé (turn.cards).

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\Cards\CardOption;
use Ludo\Rules\Cards\CardTarget;

/**
 * Cartes proposées au joueur actif : [nom, faces, cibles], une cible étant
 * [place, personnage, position après le recul].
 */
$offered = fn (Table $table): array => array_map(fn (CardOption $option) => [
    $option->card->value,
    $option->faces,
    array_map(
        fn (CardTarget $target) => [intdiv($target->playerId, 10), $target->pawn, $target->push?->targetTo],
        $option->targets,
    ),
], $table->state->cards());

return [
    'Une entrée par sorte de carte, dans l\'ordre de la main' => function (Checker $check) use ($offered): void {
        // Place 3 : un personnage en case 31 (progress 3), un autre à l'écurie.
        $table = (new Table([3 => [3, null, null, null]], [1, 3]))
            ->setCards([1 => ['forcePush', 'loadedDice', 'forcePush', 'cursedRoll']]);
        $check->same([
            ['forcePush', [], [[3, 0, 1]]],
            ['loadedDice', [1, 2, 3, 4, 5, 6], []],
            ['cursedRoll', [], [[3, null, null]]],
        ], $offered($table), 'cartes proposées');
    },
    'Sans cible permise, Lancer maudit et Poussée de force ne sont pas proposés' => function (Checker $check) use ($offered): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['forcePush', 'cursedRoll', 'doubleSprint']]);
        $table->state->players[3]->cursed = true;
        $check->same([['doubleSprint', [], []]], $offered($table), 'cartes proposées');
        $check->same(
            "Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée).",
            $table->cardRefusal('forcePush', null, 3, 0),
            'Poussée de force refusée',
        );
        $check->same('Ce joueur est déjà maudit.', $table->cardRefusal('cursedRoll', null, 3), 'Lancer maudit refusé');
    },
    'Une carte se joue avant le premier lancer du tour' => function (Checker $check) use ($offered): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['loadedDice', 'doubleSprint']]);
        $table->roll(6);
        $check->same([], $offered($table), 'rien pendant « move »');
        $message = $table->cardRefusal('loadedDice', 3, null, null, 'WRONG_STEP');
        $check->same('Une carte se joue avant le premier lancer du tour.', $message, 'pendant « move »');

        // Relance après le 6 : de nouveau « roll », mais le dé a déjà été lancé.
        $table->move(0);
        $check->same([1, 'roll', []], [$table->activeSeat(), $table->step(), $offered($table)], 'pendant la relance');
        $table->cardRefusal('doubleSprint', null, null, null, 'WRONG_STEP');
    },
    'Une seule carte par tour' => function (Checker $check) use ($offered): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['loadedDice', 'doubleSprint', 'loadedDice']]);
        $table->card('loadedDice', 3);
        $check->same([], $offered($table), 'plus rien de proposé');
        $check->true($table->state->turn->cardPlayed, 'carte jouée');
        $message = $table->cardRefusal('doubleSprint');
        $check->same('Vous avez déjà joué une carte pendant ce tour.', $message, 'deuxième carte');
        $table->cardRefusal('loadedDice', 5);
    },
    'Carte et pouvoir dans le même tour, dans les deux ordres' => function (Checker $check): void {
        // Chevalier de la place 1 en 10, adversaire en case 11 (progress 39).
        $pawns = [1 => [null, 10, null, null], 3 => [39, null, null, null]];
        $table = (new Table($pawns, [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->card('loadedDice', 2)->power('shieldBash', 1, 3, 0);
        $check->same([true, true], [$table->state->turn->cardPlayed, $table->state->turn->powerUsed], 'carte puis pouvoir');

        $table = (new Table($pawns, [1, 3]))->setCards([1 => ['loadedDice']]);
        $table->power('shieldBash', 1, 3, 0)->card('loadedDice', 2);
        $check->same([true, true], [$table->state->turn->cardPlayed, $table->state->turn->powerUsed], 'pouvoir puis carte');
        $table->roll(5);
        $check->same(2, $table->events[0]->data['face'], 'le Dé pipé compte encore');
    },
    'Carte absente de la main : refusée' => function (Checker $check): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['loadedDice']]);
        $check->same("Vous n'avez pas cette carte en main.", $table->cardRefusal('doubleSprint'), 'message');
    },
    'La carte jouée part à la défausse ; étape et minuteur ne changent pas' => function (Checker $check): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['cursedRoll', 'doubleSprint', 'cursedRoll']], null, ['forcePush']);
        $before = $table->state->turn;
        $table->card('cursedRoll', null, 3);
        $check->same(['doubleSprint', 'cursedRoll'], $table->hand(1), 'main');
        $check->same(['forcePush', 'cursedRoll'], array_map(fn ($c) => $c->value, $table->state->discard), 'défausse');
        $turn = $table->state->turn;
        $check->same(
            [$before->seat, 'roll', $before->deadlineMs, false, 0],
            [$turn->seat, $turn->step->value, $turn->deadlineMs, $turn->hasRolled, $turn->sixesInARow],
            'tour',
        );
        $check->same(['cardPlayed'], $table->eventTypes(), 'événements');
        $check->same(['card' => 'cursedRoll', 'target' => ['playerId' => 30]], $table->events[0]->data, 'données');
        $check->same([], $table->events[0]->readers, 'carte jouée visible de tous');
    },
];
