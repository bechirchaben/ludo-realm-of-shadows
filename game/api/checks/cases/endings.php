<?php

// Arrivée des 4 personnages, victoire et classement.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\GameStatus;

// Un joueur qui gagne avec un 6.
$almost = [59, 60, 60, 60];

return [
    'Les 4 personnages peuvent arriver, le premier joueur gagne' => function (Checker $check): void {
        $table = new Table([1 => [59, 59, 59, 59]]);
        foreach ([0, 1, 2, 3] as $pawn) {
            if ($pawn === 3) {
                // Paquet et défausse vides, place 2 sans carte : elle devra piocher.
                $table->setCards([1 => ['loadedDice'], 2 => []], [], []);
            }

            $table->roll(6)->move($pawn);
            $check->same(60, $table->pawns(1)[$pawn], "personnage $pawn");
            // Le joueur 1 relance (il a fait 6), puis les 3 autres jouent : avec
            // un 1, personne ne peut bouger.
            for ($i = 0; $i < 4 && $pawn < 3; $i++) {
                $table->roll(1);
            }
        }
        // Les cartes du classé vont à la défausse : le paquet était vide, le joueur
        // suivant pioche dans la défausse mélangée.
        $check->same(['moved', 'finished', 'deckShuffled', 'cardDrawn'], $table->eventTypes(), 'événements');
        $check->same(['rank' => 1], $table->events[1]->data, 'rang annoncé');
        $check->same(1, $table->state->players[1]->rank, 'rang');
        $check->same(GameStatus::Playing, $table->state->status, 'les autres continuent');
        $check->same(2, $table->activeSeat(), 'place active');
    },
    "Dernier personnage rentré avec un 6 : le tour s'arrête" => function (Checker $check): void {
        $table = (new Table([1 => [59, 60, 60, 60]]))->roll(6)->move(0);
        $check->same(1, $table->state->players[1]->rank, 'rang');
        $check->same(2, $table->activeSeat(), 'place active');
        $check->same('roll', $table->step(), 'étape');
        $check->same(0, $table->state->turn->sixesInARow, 'compte des 6');
    },
    'Personnage rentré avec un 6, mais pas le dernier : relance' => function (Checker $check): void {
        $table = (new Table([1 => [59, 10, 60, 60]]))->roll(6)->move(0);
        $check->same(1, $table->activeSeat(), 'même joueur');
        $check->same('roll', $table->step(), 'étape');
    },
    'Un joueur classé est sauté' => function (Checker $check) use ($almost): void {
        $table = (new Table([1 => $almost, 2 => $almost]))->roll(6)->move(0)->roll(6)->move(0);
        $check->same(2, $table->state->players[2]->rank, 'rang du joueur 2');
        foreach ([3, 4, 3, 4] as $seat) {
            $check->same($seat, $table->activeSeat(), 'place active');
            $table->roll(1);
        }
        $check->refused('NOT_YOUR_TURN', fn () => $table->roll(1, 1));
    },
    'Le temps écoulé saute aussi les joueurs classés' => function (Checker $check) use ($almost): void {
        $table = (new Table([1 => $almost]))->roll(6)->move(0)->roll(1)->roll(1);
        $check->same(4, $table->activeSeat(), 'place active');
        $table->nowMs += 60_000;
        $check->same(2, $table->expire()->activeSeat(), 'place active après le délai');
    },
    'Trois joueurs classés : fin de partie, le dernier est 4e' => function (Checker $check) use ($almost): void {
        $table = new Table([1 => [5, null, null, null], 2 => $almost, 3 => $almost, 4 => $almost]);
        $table->roll(1)->move(0)->roll(6)->move(0)->roll(6)->move(0)->roll(6)->move(0);
        $check->same(['moved', 'finished', 'gameOver'], $table->eventTypes(), 'événements');
        $check->same(20, $table->events[2]->playerId, 'vainqueur');
        $check->same([1 => 4, 2 => 1, 3 => 2, 4 => 3], $table->ranks(), 'classement');
        $check->same(GameStatus::Finished, $table->state->status, 'statut');
        $check->same(null, $table->state->turn, 'tour');
        $check->refused('GAME_NOT_PLAYING', fn () => $table->roll(1, 1));
    },
];
