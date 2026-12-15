<?php

// Relance après une capture.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

// Case 20 : place 1 en 20, place 2 en 6. Le Mage (personnage 2) capture.
$victim = [2 => [6, null, null, null]];

return [
    'Une capture donne une relance : même joueur, même échéance' => function (Checker $check) use ($victim): void {
        $table = new Table([1 => [null, null, 18, null]] + $victim);
        $deadline = $table->state->turn->deadlineMs;
        $table->nowMs += 20_000;
        $table->roll(2)->move(2);
        $turn = $table->state->turn;
        $check->same([1, 'roll', null, 0], [$turn->seat, $table->step(), $turn->face, $turn->sixesInARow], 'tour');
        $check->same($deadline, $turn->deadlineMs, 'échéance');
        $check->true($table->events[0]->data['extraRoll'], 'relance annoncée');
        $table->roll(2)->move(2);
        $check->same(false, $table->events[0]->data['extraRoll'], 'sans capture ni 6');
        $check->same(2, $table->activeSeat(), 'la main passe');
    },
    "Un 6 qui capture ne donne qu'une relance" => function (Checker $check) use ($victim): void {
        $table = (new Table([1 => [null, null, 14, null]] + $victim))->roll(6)->move(2);
        $check->same(1, count($table->events[0]->data['captured']), 'captures');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'relance');
        $check->same(1, $table->state->turn->sixesInARow, 'nombre de 6');
        $check->same(2, $table->roll(2)->move(2)->activeSeat(), 'une seule');
    },
    'Deux captures de suite : deux relances' => function (Checker $check): void {
        $table = new Table([1 => [null, null, 18, null], 2 => [6, null, 8, null]]);
        $table->roll(2)->move(2)->roll(2)->move(2);
        $check->same([null, null, null, null], $table->pawns(2), 'joueur 2');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'deuxième relance');
    },
    '6, capture avec un 3, 6 : un seul 6 de suite' => function (Checker $check): void {
        // 11 + 6 = 17, puis 17 + 3 = case 20.
        $table = new Table([1 => [null, null, 11, null], 2 => [6, null, null, null]]);
        $table->roll(6)->move(2)->roll(3)->move(2);
        $check->same([1, 0], [$table->activeSeat(), $table->state->turn->sixesInARow], 'relance, compte à zéro');
        $table->roll(6);
        $data = $table->events[0]->data;
        $check->same([1, false], [$data['sixesInARow'], $data['turnCancelled']], 'premier 6 après la capture');
        $table->move(2)->roll(6)->move(2)->roll(6);
        $check->true($table->events[0]->data['turnCancelled'], 'troisième 6 de suite');
        $check->same(2, $table->activeSeat(), 'place active');
    },
    'Capture avec le deuxième 6, puis un troisième : tour arrêté, capture gardée' => function (
        Checker $check,
    ): void {
        $table = new Table([1 => [null, null, 8, null], 2 => [6, null, null, null]]);
        $table->roll(6)->move(2)->roll(6)->move(2)->roll(6);
        $check->true($table->events[0]->data['turnCancelled'], 'tour arrêté');
        $check->same([20, null], [$table->pawns(1)[2], $table->pawns(2)[0]], 'capture gardée');
        $check->same(2, $table->activeSeat(), 'place active');
    },
    'Le temps écoulé pendant une relance fait passer la main' => function (Checker $check) use ($victim): void {
        $table = (new Table([1 => [null, null, 18, null]] + $victim))->roll(2)->move(2);
        $table->nowMs += 60_000;
        $check->same(2, $table->expire()->activeSeat(), 'place active');
    },
    'Dernier personnage rentré : aucune relance, et aucune annoncée' => function (Checker $check): void {
        $table = (new Table([1 => [60, 60, 59, 60]]))->roll(6)->move(2);
        $data = $table->events[0]->data;
        $check->same([true, false], [$data['arrived'], $data['extraRoll']], 'dernier personnage');
        $check->same(2, $table->activeSeat(), 'la main passe');

        $table = (new Table([1 => [60, 10, 59, 60]]))->roll(6)->move(2);
        $data = $table->events[0]->data;
        $check->same([true, true], [$data['arrived'], $data['extraRoll']], 'pas le dernier');
        $check->same(1, $table->activeSeat(), 'il relance');
    },
];
