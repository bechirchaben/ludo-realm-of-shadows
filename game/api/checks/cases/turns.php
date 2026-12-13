<?php

// Ordre des joueurs, dé, relances, trois 6 et minuteur.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\PlayerState;

return [
    'Les 4 joueurs jouent à tour de rôle, puis on recommence' => function (Checker $check): void {
        $table = new Table();
        foreach ([1, 2, 3, 4, 1, 2] as $seat) {
            $check->same($seat, $table->activeSeat(), 'place active');
            $table->roll(3);
            $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement possible');
        }
    },
    'La partie commence seulement avec 4 joueurs' => function (Checker $check): void {
        $players = [1 => new PlayerState(10, 1, 'A'), 2 => new PlayerState(20, 2, 'B')];
        $refused = false;
        try {
            (new GameEngine())->start(new GameState(GameStatus::Waiting, $players), 0);
        } catch (LogicException) {
            $refused = true;
        }
        $check->true($refused, 'départ refusé à 2 joueurs');
    },
    "Un joueur ne peut ni lancer ni déplacer pendant le tour d'un autre" => function (Checker $check): void {
        $table = new Table([1 => [5, null, null, null], 2 => [5, null, null, null]]);
        $check->refused('NOT_YOUR_TURN', fn () => $table->roll(6, 2));
        $table->roll(4);
        $check->refused('NOT_YOUR_TURN', fn () => $table->move(0, 2));
        $check->same([5, null, null, null], $table->pawns(2), 'personnages du joueur 2');
    },
    'Lancer deux fois, ou déplacer sans lancer, est refusé' => function (Checker $check): void {
        $table = new Table([1 => [5, null, null, null]]);
        $check->refused('WRONG_STEP', fn () => $table->move(0));
        $table->roll(4);
        $check->refused('WRONG_STEP', fn () => $table->roll(4));
    },
    'Un 6 donne un nouveau lancer après le déplacement' => function (Checker $check): void {
        $table = (new Table())->roll(6);
        $check->true($table->events[0]->data['extraRoll'], 'relance annoncée');
        $table->move(0);
        $check->same(1, $table->activeSeat(), 'même joueur');
        $check->same('roll', $table->step(), 'étape');
        $check->same(1, $table->state->turn->sixesInARow, 'nombre de 6');
    },
    'Un 6 sans déplacement possible : relance immédiate' => function (Checker $check): void {
        $table = (new Table([1 => [55, 54, 53, 56]]))->roll(6);
        $check->same(1, $table->activeSeat(), 'même joueur');
        $check->same('roll', $table->step(), 'étape');
        $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement');
        $check->true($table->events[0]->data['extraRoll'], 'relance');
    },
    'Après la relance, une autre face termine le tour' => function (Checker $check): void {
        $table = (new Table())->roll(6)->move(0)->roll(2);
        $check->same(0, $table->state->turn->sixesInARow, 'compte des 6 remis à zéro');
        $table->move(0);
        $check->same(2, $table->activeSeat(), 'place active');
    },
    'Troisième 6 : tour arrêté sans déplacement, les précédents sont gardés' => function (Checker $check): void {
        $table = (new Table())->roll(6)->move(0)->roll(6)->move(0)->roll(6);
        $check->same([6, null, null, null], $table->pawns(1), 'déplacements gardés');
        $check->same(2, $table->activeSeat(), 'place active');
        $check->same(0, $table->state->turn->sixesInARow, 'compte du joueur suivant');
        $check->same([
            'face' => 6,
            'extraRoll' => false,
            'sixesInARow' => 3,
            'turnCancelled' => true,
            'noMovePossible' => false,
        ], $table->events[0]->data, 'événement');
    },
    'Les 6 sans déplacement comptent aussi dans les trois 6' => function (Checker $check): void {
        $table = (new Table([1 => [55, 54, 53, 56]]))->roll(6)->roll(6)->roll(6);
        $check->same(2, $table->activeSeat(), 'place active');
    },
    'Minuteur : 60 s, puis la main passe sans coup automatique' => function (Checker $check): void {
        $table = (new Table([1 => [5, null, null, null]]))->roll(4);
        $table->nowMs += 59_999;
        $check->same(false, $table->isExpired(), 'écoulé 1 ms avant la fin');
        $table->nowMs += 1;
        $check->true($table->isExpired(), 'écoulé après 60 s');
        $table->expire();
        $check->same(['timedOut'], $table->eventTypes(), 'événements');
        $check->same(10, $table->events[0]->playerId, 'joueur en retard');
        $check->same([5, null, null, null], $table->pawns(1), 'personnages inchangés');
        $check->same(2, $table->activeSeat(), 'place active');
        $check->same('roll', $table->step(), 'étape');
        $check->same($table->nowMs + 60_000, $table->state->turn->deadlineMs, 'nouvelle échéance');
    },
    'Le minuteur ne repart pas lors des relances' => function (Checker $check): void {
        $table = new Table();
        $deadline = $table->state->turn->deadlineMs;
        $table->nowMs += 20_000;
        $table->roll(6)->move(0);
        $check->same($deadline, $table->state->turn->deadlineMs, 'échéance après un 6 joué');
        $table->nowMs += 20_000;
        $table->roll(2)->move(0);
        $check->same($table->nowMs + 60_000, $table->state->turn->deadlineMs, 'échéance du joueur suivant');

        $blocked = new Table([1 => [55, 54, 53, 56]]);
        $blocked->nowMs += 20_000;
        $blocked->roll(6);
        $check->same($deadline, $blocked->state->turn->deadlineMs, 'échéance après un 6 sans déplacement');
    },
    "Le moteur ne modifie jamais l'état reçu" => function (Checker $check): void {
        $table = new Table([1 => [15, null, null, null], 2 => [4, null, null, null]]);
        $original = $table->state;
        $before = serialize($original);
        $table->roll(2)->move(0);
        $check->same(null, $table->pawns(2)[0], 'capture faite dans le nouvel état');
        $check->same($before, serialize($original), 'état de départ');
    },
];
