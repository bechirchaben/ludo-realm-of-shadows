<?php

// Rythme du Tour Nocturne (règle 30) : 5 tours complets de jour, puis 2 de nuit, en
// boucle. Un tour sauté compte, le tour en plus d'un Sprint double et une relance
// non. Joueur de la place n : identifiant n × 10. Écrit à la main, d'après docs/api.md.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\NightSetup;
use Ludo\Checks\Table;
use Ludo\Checks\TrapSetup;
use Ludo\Rules\GameEvent;
use Ludo\Rules\Night\RoundClock;

/** [type, joueur] de chaque événement de la dernière action. */
$summary = fn (Table $table): array => array_map(fn (GameEvent $e) => [$e->type->value, $e->playerId], $table->events);

/** [place active, tour complet, place qui l'a ouvert, phase]. */
$clock = fn (Table $table): array => [
    $table->activeSeat(),
    $table->state->clock->round,
    $table->state->clock->firstSeat,
    $table->state->clock->phase()->value,
];

return [
    '5 tours complets de jour, puis 2 de nuit, en boucle' => function (Checker $check): void {
        // À deux, personne ne sort de l'écurie avec un 2 : chaque lancer est un tour.
        $table = new Table([], [1, 3]);
        $check->same(['phase' => 'day', 'round' => 1, 'roundsLeft' => 5], NightSetup::viewOf($table, 1)['clock'], 'lancement');
        // Tours complets restants, pour les tours complets 1 à 16.
        $roundsLeft = [1 => 5, 4, 3, 2, 1, 2, 1, 5, 4, 3, 2, 1, 2, 1, 5, 4];
        $phases = [];

        for ($turn = 1; $turn <= 30; $turn++) {
            $table->roll(2);
            $round = intdiv($turn, 2) + 1;
            $phase = in_array($round, [6, 7, 13, 14], true) ? 'night' : 'day';
            $expected = ['phase' => $phase, 'round' => $round, 'roundsLeft' => $roundsLeft[$round]];
            $check->same($expected, NightSetup::viewOf($table, 3)['clock'], "après le tour $turn");

            foreach ($table->events as $index => $event) {
                if ($event->type->value === 'phaseChanged') {
                    $phases[] = [$event->data, $event->playerId, $index];
                }
            }
        }

        // La nuit tombe au début des tours complets 6 et 13, le jour se lève au début
        // des 8 et 15 : au tour de la place 1, juste après le lancer qui finit le précédent.
        $check->same([
            [['phase' => 'night', 'round' => 6], 10, 1],
            [['phase' => 'day', 'round' => 8], 10, 1],
            [['phase' => 'night', 'round' => 13], 10, 1],
            [['phase' => 'day', 'round' => 15], 10, 1],
        ], $phases, 'phaseChanged');
    },
    'Avant la pioche du tour qui commence' => function (Checker $check) use ($summary): void {
        $table = new Table([], [1, 3]);
        $table->roll(2);
        $table->state->clock = new RoundClock(5, 1);
        $table->roll(2);
        $check->same([['rolled', 30], ['phaseChanged', 10], ['cardDrawn', 10]], $summary($table), 'événements');
        $check->same(['phase' => 'night', 'round' => 6], $table->events[1]->data, 'la nuit tombe');
    },
    'Le tour en plus et la relance ne comptent pas' => function (Checker $check) use ($clock): void {
        $table = (new Table([], [1, 3]))->setCards([1 => ['doubleSprint']]);
        $table->card('doubleSprint')->roll(2);
        $check->same([true, [1, 1, 1, 'day']], [$table->state->turn->bonus, $clock($table)], 'tour en plus : même tour complet');
        $table->roll(2);
        $check->same([3, 1, 1, 'day'], $clock($table), 'puis la place 3');
        $table->roll(2);
        $check->same([1, 2, 1, 'day'], $clock($table), 'tour complet suivant');

        $table = (new Table([1 => [5, null, null, null]], [1, 3]))->roll(6)->move(0);
        $check->same(['roll', [1, 1, 1, 'day']], [$table->step(), $clock($table)], 'relance : même tour complet');
    },
    'Un tour sauté compte, et la nuit peut tomber sur lui' => function (Checker $check) use ($summary, $clock): void {
        // La place 1 tombe dans la Fosse de la place 3 (case 16) : son prochain tour est sauté.
        $table = TrapSetup::place(new Table([1 => [null, 10, null, null]], [1, 2, 3]), [[3, 'pitTrap', 16]]);
        $table->roll(6)->move(1)->roll(1);
        $check->same([3, 1, 1, 'day'], $clock($table), 'même tour complet');
        $table->state->clock = new RoundClock(5, 1);
        $table->roll(1);
        $check->same([['rolled', 30], ['phaseChanged', 10], ['turnSkipped', 10], ['cardDrawn', 20]], $summary($table), 'événements');
        $check->same([2, 6, 1, 'night'], $clock($table), 'le tour sauté ouvre le tour complet');
        $table->roll(1)->roll(1);
        $check->same([1, 7, 1, 'night'], $clock($table), 'puis la place 1 rejoue : tour complet suivant');
    },
    'À deux, deux tours sautés : deux tours complets dans la même action' => function (Checker $check) use ($summary, $clock): void {
        $table = (new Table([], [1, 3]))->roll(2);
        // Dernier tour complet de nuit ; les deux joueurs sont tombés dans une Fosse.
        $table->state->clock = new RoundClock(7, 1);
        $table->state->players[1]->skipNext = true;
        $table->state->players[3]->skipNext = true;
        $table->roll(2);
        $check->same(
            [['rolled', 30], ['phaseChanged', 10], ['turnSkipped', 10], ['turnSkipped', 30], ['cardDrawn', 10]],
            $summary($table),
            'événements',
        );
        $check->same(['phase' => 'day', 'round' => 8], $table->events[1]->data, 'le jour se lève une fois');
        $check->same([1, 9, 1, 'day'], $clock($table), 'tour complet 8 fait de deux tours sautés');
    },
    'Un joueur parti : le tour complet se finit sans lui' => function (Checker $check) use ($clock): void {
        $table = (new Table([], [1, 2, 3]))->roll(2);
        $table->leave(1);
        $table->roll(2);
        $check->same([3, 1, 1, 'day'], $clock($table), 'tour complet 1');
        $table->roll(2);
        $check->same([2, 2, 2, 'day'], $clock($table), 'la place 2 ouvre le tour complet 2');

        // Celui qui a ouvert le tour complet part pendant son tour.
        $table = new Table([], [1, 2, 3]);
        $table->leave(1);
        $check->same([2, 1, 1, 'day'], $clock($table), 'départ pendant son tour');
        $table->roll(2)->roll(2);
        $check->same([2, 2, 2, 'day'], $clock($table), 'tour complet suivant');
    },
    'Partie finie : plus de jour ni de nuit' => function (Checker $check): void {
        $table = NightSetup::at(new Table([], [1, 3]))->leave(3);
        $check->same([null, null], [$table->state->clock, NightSetup::viewOf($table, 1)['clock']], 'horloge');
    },
];
