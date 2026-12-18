<?php

// Parties à 2, 3 ou 4 joueurs : places, départ, ordre des tours, classement.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\SeededRandomness;
use Ludo\Checks\Table;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\PlayerState;

// Un joueur qui gagne avec un 6.
$almost = [59, 60, 60, 60];

/** Partie en attente, avec un joueur à chacune de ces places. */
$waiting = function (array $seats): GameState {
    $players = [];
    foreach ($seats as $seat) {
        $players[$seat] = new PlayerState($seat * 10, $seat, "Joueur $seat");
    }

    return new GameState(GameStatus::Waiting, $players);
};

$startRefused = function (GameState $state): bool {
    try {
        (new GameEngine(new SeededRandomness()))->start($state, 0);
    } catch (LogicException) {
        return true;
    }

    return false;
};

return [
    "Les places sont données dans l'ordre 1, 3, 2, 4" => function (Checker $check) use ($waiting): void {
        $seats = [];
        foreach ([1, 3, 2, 4] as $expected) {
            $seat = $waiting($seats)->nextFreeSeat();
            $check->same($expected, $seat, 'place donnée');
            $seats[] = $seat;
        }
        $check->same(null, $waiting($seats)->nextFreeSeat(), 'partie complète');
        $check->same(3, $waiting([1, 2])->nextFreeSeat(), 'première place libre, pas le nombre de joueurs');
    },
    "Départ avec 2, 3 ou 4 joueurs, une seule fois, l'hôte en premier" => function (Checker $check) use (
        $waiting,
        $startRefused,
    ): void {
        $check->true($startRefused($waiting([1])), 'refusé à 1 joueur');
        foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
            $outcome = (new GameEngine(new SeededRandomness()))->start($waiting($seats), 0);
            $check->same(GameStatus::Playing, $outcome->state->status, 'statut');
            $check->same(1, $outcome->state->turn->seat, 'place active');
            $check->same(10, $outcome->events[0]->playerId, 'joueur annoncé');
            $check->same($seats, array_keys($outcome->state->players), 'places inchangées');
            $check->true($startRefused($outcome->state), 'second départ refusé');
        }
    },
    'À 2 : places 1 → 3 → 1, les places vides sont sautées' => function (Checker $check): void {
        $table = new Table([], [1, 3]);
        foreach ([1, 3, 1, 3, 1] as $seat) {
            $check->same($seat, $table->activeSeat(), 'place active');
            $table->roll(3);
        }
    },
    'À 3 : places 1 → 2 → 3 → 1' => function (Checker $check): void {
        $table = new Table([], [1, 2, 3]);
        foreach ([1, 2, 3, 1, 2, 3, 1] as $seat) {
            $check->same($seat, $table->activeSeat(), 'place active');
            $table->roll(3);
        }
    },
    'Temps écoulé et troisième 6 sautent aussi les places vides' => function (Checker $check): void {
        $table = new Table([], [1, 3]);
        foreach ([3, 1, 3] as $seat) {
            $table->nowMs += 60_000;
            $check->same($seat, $table->expire()->activeSeat(), 'place active après le délai');
        }
        $table->roll(6)->move(0)->roll(6)->move(0)->roll(6);
        $check->same(1, $table->activeSeat(), 'place active après trois 6');
    },
    'À 2 : capture entre les places 1 et 3, dans les deux sens' => function (Checker $check): void {
        // Place 1 : 28 + 2 = case 30. Place 3 : 28 + 2 = case 30.
        $table = (new Table([1 => [28, null, null, null], 3 => [2, 9, null, null]], [1, 3]))->roll(2)->move(0);
        $check->same([['playerId' => 30, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([null, 9, null, null], $table->pawns(3), 'place 3');

        // Place 3 : 28 + 31 + 2 = 61, donc case 5 après un tour. Place 1 : case 5.
        $table = new Table([1 => [5, 20, null, null], 3 => [31, null, null, null]], [1, 3]);
        $table->roll(1)->move(1)->roll(2)->move(0);
        $check->same([['playerId' => 10, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([null, 21, null, null], $table->pawns(1), 'place 1');
    },
    'À 2 : pas de capture sur la case de départ adverse' => function (Checker $check): void {
        $table = (new Table([1 => [null, null, 27, null], 3 => [0, null, null, null]], [1, 3]))->roll(1)->move(2);
        $check->same(28, $table->pawns(1)[2], 'même case');
        $check->same([], $table->events[0]->data['captured'], 'captures');
        $check->same(0, $table->pawns(3)[0], 'place 3');
    },
    'À 2 : le premier arrivé termine la partie, le dernier est 2e' => function (Checker $check) use ($almost): void {
        $table = (new Table([1 => $almost], [1, 3]))->roll(6)->move(0);
        $check->same(['moved', 'finished', 'gameOver'], $table->eventTypes(), 'événements');
        $check->same([10, 10], [$table->events[1]->playerId, $table->events[2]->playerId], 'vainqueur');
        $check->same([1 => 1, 3 => 2], $table->ranks(), 'classement');
        $check->same(GameStatus::Finished, $table->state->status, 'statut');
        $check->same(null, $table->state->turn, 'tour');
        $check->refused('GAME_NOT_PLAYING', fn () => $table->roll(1, 3));
    },
    "À 2 : l'invité peut gagner aussi" => function (Checker $check): void {
        $table = (new Table([3 => [59, 60, 60, 60]], [1, 3]))->roll(1)->roll(6)->move(0);
        $check->same(30, $table->events[2]->playerId, 'vainqueur');
        $check->same([1 => 2, 3 => 1], $table->ranks(), 'classement');
    },
    'À 3 : fin au deuxième classé, le dernier est 3e' => function (Checker $check) use ($almost): void {
        $table = new Table([1 => [5, null, null, null], 2 => $almost, 3 => $almost], [1, 2, 3]);
        $table->roll(1)->move(0)->roll(6)->move(0);
        $check->same(['moved', 'finished', 'cardDrawn'], $table->eventTypes(), 'premier classé : la partie continue');
        // La place 2 (classée) et la place 4 (vide) sont sautées.
        foreach ([3, 1] as $seat) {
            $check->same($seat, $table->activeSeat(), 'place active');
            $table->nowMs += 60_000;
            $table->expire();
        }
        $check->same(3, $table->activeSeat(), 'place active');
        $table->roll(6)->move(0);
        $check->same(['moved', 'finished', 'gameOver'], $table->eventTypes(), 'événements de fin');
        $check->same(20, $table->events[2]->playerId, 'vainqueur');
        $check->same([1 => 3, 2 => 1, 3 => 2], $table->ranks(), 'classement');
        $check->same(GameStatus::Finished, $table->state->status, 'statut');
    },
];
