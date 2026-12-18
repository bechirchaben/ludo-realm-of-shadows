<?php

// Sprint double (règle 20) : un tour complet en plus quand le tour s'arrête.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\GameEvent;

/** [type, joueur] de chaque événement. */
$who = fn (Table $table): array => array_map(fn (GameEvent $e) => [$e->type->value, $e->playerId], $table->events);

/** Partie à deux où la place 1 a un Sprint double et le paquet est connu. */
$sprinter = fn (array $pawns = []): Table => (new Table($pawns, [1, 3]))
    ->setCards([1 => ['doubleSprint'], 3 => []], ['loadedDice', 'forcePush', 'cursedRoll', 'cursedRoll']);

return [
    'Fin normale du tour : le même joueur rejoue, pioche comprise' => function (Checker $check) use ($who, $sprinter): void {
        $table = $sprinter();
        $table->card('doubleSprint');
        $check->same([true, false], [$table->state->turn->sprintPending, $table->state->turn->bonus], 'Sprint en attente');
        $table->nowMs += 30_000;
        $table->roll(2);
        $check->same([['rolled', 10], ['bonusTurn', 10], ['cardDrawn', 10]], $who($table), 'événements');
        $turn = $table->state->turn;
        $check->same(
            [1, true, false, false, false, $table->nowMs + 60_000],
            [$turn->seat, $turn->bonus, $turn->sprintPending, $turn->hasRolled, $turn->cardPlayed, $turn->deadlineMs],
            'tour en plus, minuteur neuf',
        );
        $check->same(['loadedDice'], $table->hand(1), 'pioche du tour en plus');

        // À la fin du tour en plus, la main passe normalement.
        $table->roll(2);
        $check->same([['rolled', 10], ['cardDrawn', 30]], $who($table), 'tour suivant');
    },
    'Pendant le tour en plus : pas de Sprint double' => function (Checker $check) use ($sprinter): void {
        $table = $sprinter();
        $table->card('doubleSprint')->roll(2);
        $table->setCards([1 => ['doubleSprint', 'loadedDice']]);
        $check->same(['loadedDice'], array_map(fn ($o) => $o->card->value, $table->state->cards()), 'cartes proposées');
        $check->same(
            "Le Sprint double ne se joue pas pendant le tour en plus qu'il donne.",
            $table->cardRefusal('doubleSprint'),
            'refus',
        );
        // Une autre carte reste permise.
        $table->card('loadedDice', 6);
        $check->true($table->state->turn->cardPlayed, 'Dé pipé joué');
    },
    'Troisième 6 : le tour s\'arrête, puis le tour en plus' => function (Checker $check) use ($who, $sprinter): void {
        $table = $sprinter();
        $table->card('doubleSprint')->roll(6)->move(0)->roll(6)->move(0)->roll(6);
        $check->true($table->events[0]->data['turnCancelled'], 'troisième 6');
        $check->same([['rolled', 10], ['bonusTurn', 10], ['cardDrawn', 10]], $who($table), 'événements');
        $check->same([1, true, 0], [$table->activeSeat(), $table->state->turn->bonus, $table->state->turn->sixesInARow], 'tour');
    },
    'Temps écoulé : le tour en plus aussi' => function (Checker $check) use ($who, $sprinter): void {
        $table = $sprinter();
        $table->card('doubleSprint');
        $table->nowMs = $table->state->turn->deadlineMs;
        $table->expire();
        $check->same([['timedOut', 10], ['bonusTurn', 10], ['cardDrawn', 10]], $who($table), 'événements');
        $check->same($table->nowMs + 60_000, $table->state->turn->deadlineMs, 'minuteur neuf');
    },
    'Rien si le joueur a fini pendant ce tour' => function (Checker $check) use ($who): void {
        $table = (new Table([1 => [59, 60, 60, 60]], [1, 2, 3]))->setCards([1 => ['doubleSprint'], 2 => []], ['loadedDice']);
        $table->card('doubleSprint')->roll(6)->move(0);
        $check->same([['moved', 10], ['finished', 10], ['cardDrawn', 20]], $who($table), 'événements');
        $check->same([2, false], [$table->activeSeat(), $table->state->turn->bonus], 'la main passe');
    },
    'Rien si le joueur quitte la partie' => function (Checker $check) use ($who): void {
        $table = (new Table([], [1, 2, 3]))->setCards([1 => ['doubleSprint'], 2 => []], ['loadedDice']);
        $table->card('doubleSprint')->leave(1);
        $check->same([['left', 10], ['cardDrawn', 20]], $who($table), 'événements');
        $check->same([2, false], [$table->activeSeat(), $table->state->turn->bonus], 'la main passe');
    },
];
