<?php

// Quitter une partie : effet sur l'hôte, le tour, les personnages et le classement.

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
$stable = [null, null, null, null];

/** Partie en attente ; $ids : identifiant de chaque place, donc ordre d'arrivée. */
$waiting = function (array $ids): GameState {
    $players = [];
    foreach ($ids as $seat => $id) {
        $players[$seat] = new PlayerState($id, $seat, "Joueur $id");
    }

    return new GameState(GameStatus::Waiting, $players);
};

/** Places des joueurs partis. */
$leftSeats = fn (Table $table): array => array_keys(
    array_filter($table->state->players, fn (PlayerState $player) => $player->left),
);

return [
    'En attente : le joueur disparaît et sa place redevient libre' => function (Checker $check) use ($waiting): void {
        $outcome = (new GameEngine(new SeededRandomness()))->leave($waiting([1 => 10, 2 => 12, 3 => 11]), 11, 0);
        $check->same([1, 2], array_keys($outcome->state->players), 'places restantes');
        $check->same(3, $outcome->state->nextFreeSeat(), 'place à redonner');
        $check->same(GameStatus::Waiting, $outcome->state->status, 'statut');
        $check->same(1, count($outcome->events), 'un seul événement');
        $event = $outcome->events[0];
        $check->same(['left', 11], [$event->type->value, $event->playerId], 'événement');
        $check->same(['name' => 'Joueur 11', 'rank' => null], $event->data, 'nom, sans rang');
        $check->same(false, $event->type->isAutomatic(), 'demandé par un joueur');
    },
    "En attente : l'hôte suivant est le plus ancien arrivé, pas la plus petite place" => function (
        Checker $check,
    ) use ($waiting): void {
        $engine = new GameEngine(new SeededRandomness());
        // Arrivés dans l'ordre : places 1, 3, 2.
        $state = $waiting([1 => 10, 2 => 12, 3 => 11]);
        $check->same(10, $state->host()->id, 'créateur');
        $state = $engine->leave($state, 10, 0)->state;
        $check->same(11, $state->host()->id, 'hôte après son départ');
        // Un nouveau prend la place 1 : il n'est pas hôte pour autant.
        $state->players[1] = new PlayerState(13, 1, 'Nouveau');
        $check->same(11, $state->host()->id, 'hôte après une arrivée');
        $outcome = $engine->start($state, 0);
        $check->same([3, 11], [$outcome->state->turn->seat, $outcome->events[0]->playerId], "l'hôte joue en premier");
    },
    'En attente : plus personne après le départ du dernier' => function (Checker $check) use ($waiting): void {
        $check->same([], (new GameEngine(new SeededRandomness()))->leave($waiting([1 => 10]), 10, 0)->state->players, 'joueurs');
    },
    'À 2 : celui qui reste gagne, pendant son tour ou non' => function (Checker $check) use ($stable): void {
        foreach ([1 => 3, 3 => 1] as $leaver => $winner) {
            $table = (new Table([1 => [5, 60, null, 57], 3 => [8, 60, null, 57]], [1, 3]))->leave($leaver);
            $check->same(['left', 'gameOver'], $table->eventTypes(), 'événements');
            $check->same([$leaver * 10, $winner * 10], [
                $table->events[0]->playerId,
                $table->events[1]->playerId,
            ], 'joueur parti, vainqueur');
            $check->same(['name' => "Joueur $leaver", 'rank' => 2], $table->events[0]->data, 'données du départ');
            $ranks = $table->ranks();
            $check->same([1, 2], [$ranks[$winner], $ranks[$leaver]], 'classement');
            $check->same([GameStatus::Finished, null], [$table->state->status, $table->state->turn], 'fin');
            $check->same($stable, $table->pawns($leaver), 'personnages du joueur parti');
            $check->same(60, $table->pawns($winner)[1], 'personnages du vainqueur gardés');
        }
    },
    'Pendant son tour, étape « roll » : la main passe avec un minuteur neuf' => function (
        Checker $check,
    ) use ($leftSeats): void {
        foreach ([[1, 2, 3], [1, 2, 3, 4]] as $seats) {
            $table = new Table([], $seats);
            $table->nowMs += 20_000;
            $table->leave(1);
            // Le joueur suivant commence son tour par la pioche.
            $check->same(['left', 'cardDrawn'], $table->eventTypes(), 'événements');
            $check->same([2, 'roll'], [$table->activeSeat(), $table->step()], 'tour');
            $check->same($table->nowMs + 60_000, $table->state->turn->deadlineMs, 'échéance');
            $check->same([1], $leftSeats($table), 'joueurs partis');
            $check->same(count($seats), $table->ranks()[1], 'dernière place');
        }
    },
    'Pendant son tour, étape « move » et après un 6 : rien ne reste de son tour' => function (Checker $check): void {
        $table = (new Table([1 => [5, null, null, null]]))->roll(6)->move(0)->roll(6);
        $check->same('move', $table->step(), 'étape avant le départ');
        $table->leave(1);
        $turn = $table->state->turn;
        $check->same([2, 'roll', null, 0], [$turn->seat, $table->step(), $turn->face, $turn->sixesInARow], 'tour');
        $check->same([1, 6], [$table->state->lastRollSeat, $table->state->lastRollFace], 'dernier lancer gardé');
    },
    "Hors de son tour : le tour en cours continue à l'identique" => function (Checker $check): void {
        $table = (new Table([1 => [5, null, null, null]], [1, 2, 3]))->roll(4);
        $before = serialize($table->state->turn);
        $table->nowMs += 20_000;
        $table->leave(2);
        $check->same($before, serialize($table->state->turn), 'tour');
        $check->same([9, 3], [$table->move(0)->pawns(1)[0], $table->activeSeat()], 'déplacement, puis place 2 sautée');
    },
    'Les personnages du joueur parti ne sont plus là : ni capture, ni tour' => function (
        Checker $check,
    ) use ($stable): void {
        // Place 1 : 15 + 2 = case 17. Place 2 : 14 + 3 = case 17.
        $table = (new Table([1 => [15, null, null, null], 2 => [3, 60, null, null]], [1, 2, 3]))->leave(2);
        $check->same($stable, $table->pawns(2), 'personnages');
        $check->same([], $table->roll(2)->move(0)->events[0]->data['captured'], 'captures');
        foreach ([3, 1, 3, 1] as $seat) {
            $table->nowMs += 60_000;
            $check->same($seat, $table->activeSeat(), 'place active');
            $table->expire();
        }
    },
    'À 4, trois départs : 4e, 3e, 2e, et le dernier gagne' => function (Checker $check): void {
        $table = (new Table())->leave(3);
        $check->same([1 => null, 2 => null, 3 => 4, 4 => null], $table->ranks(), 'premier départ');
        $table->leave(1);
        $check->same([1 => 3, 2 => null, 3 => 4, 4 => null], $table->ranks(), 'deuxième départ');
        $check->same([2, GameStatus::Playing], [$table->activeSeat(), $table->state->status], 'tour');
        $table->leave(4);
        $check->same(['left', 'gameOver'], $table->eventTypes(), 'événements');
        $check->same([1 => 3, 2 => 1, 3 => 4, 4 => 2], $table->ranks(), 'classement');
        $check->same(20, $table->events[1]->playerId, 'vainqueur');
    },
    'Départ puis arrivées : les premiers à finir gardent les premières places' => function (
        Checker $check,
    ) use ($almost): void {
        $table = (new Table([1 => $almost, 2 => $almost]))->leave(4);
        $table->roll(6)->move(0);
        $check->same(['rank' => 1], $table->events[1]->data, 'premier');
        $check->same(GameStatus::Playing, $table->state->status, 'la partie continue');
        $table->roll(6)->move(0);
        $check->same(['moved', 'finished', 'gameOver'], $table->eventTypes(), 'événements');
        $check->same([1 => 1, 2 => 2, 3 => 3, 4 => 4], $table->ranks(), 'classement');
        $check->same(10, $table->events[2]->playerId, 'vainqueur');
    },
    'Arrivée puis départs : le dernier prend la place qui reste' => function (Checker $check) use ($almost): void {
        $table = (new Table([1 => $almost]))->roll(6)->move(0)->leave(2);
        $check->same([1 => 1, 2 => 4, 3 => null, 4 => null], $table->ranks(), 'premier départ');
        $table->leave(4);
        $check->same(['left', 'gameOver'], $table->eventTypes(), 'événements');
        $check->same([1 => 1, 2 => 4, 3 => 2, 4 => 3], $table->ranks(), 'classement');
        $check->same(10, $table->events[1]->playerId, 'vainqueur : celui qui a fini');
    },
    'Un joueur classé part : rang, personnages et tour ne changent pas' => function (
        Checker $check,
    ) use ($almost, $leftSeats): void {
        $table = (new Table([1 => $almost], [1, 2, 3]))->roll(6)->move(0);
        $turn = serialize($table->state->turn);
        $table->leave(1);
        $check->same(['left'], $table->eventTypes(), 'événements');
        $check->same(['name' => 'Joueur 1', 'rank' => 1], $table->events[0]->data, 'données');
        $check->same([60, 60, 60, 60], $table->pawns(1), 'personnages');
        $check->same([1 => 1, 2 => null, 3 => null], $table->ranks(), 'classement');
        $check->same($turn, serialize($table->state->turn), 'tour');
        // Le vainqueur reste le vainqueur, même parti.
        $table->leave(2);
        $check->same([1 => 1, 2 => 3, 3 => 2], $table->ranks(), 'classement final');
        $check->same(10, $table->events[1]->playerId, 'vainqueur annoncé');
        $check->same([1, 2], $leftSeats($table), 'joueurs partis');
    },
    'Partie finie : seul « left » change' => function (Checker $check) use ($almost): void {
        $table = (new Table([1 => $almost, 3 => [7, null, 60, null]], [1, 3]))->roll(6)->move(0)->leave(3);
        $check->same(['left'], $table->eventTypes(), 'événements');
        $check->same([1 => 1, 3 => 2], $table->ranks(), 'classement');
        $check->same([7, null, 60, null], $table->pawns(3), 'personnages');
        $check->same([GameStatus::Finished, null], [$table->state->status, $table->state->turn], 'fin');
        $table->leave(1);
        $check->same([1 => 1, 3 => 2], $table->ranks(), 'classement après le dernier départ');
    },
    'Partir deux fois est impossible' => function (Checker $check): void {
        $table = (new Table())->leave(2);
        $refused = false;
        try {
            $table->leave(2);
        } catch (LogicException) {
            $refused = true;
        }
        $check->true($refused, 'refus');
        $check->refused('NOT_YOUR_TURN', fn () => $table->roll(3, 2));
    },
    "Le moteur ne modifie jamais l'état reçu" => function (Checker $check): void {
        $table = new Table([1 => [5, null, null, null]], [1, 3]);
        $original = $table->state;
        $before = serialize($original);
        $table->leave(1);
        $check->same($before, serialize($original), 'état de départ');
    },
];
