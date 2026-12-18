<?php

// Tour sauté après une Fosse piégée (règle 27), pièges du poseur parti ou classé
// (règle 28), parties anciennes à 11 cartes. Joueur de la place n : identifiant n × 10.
// Dans chaque partie, la place 1 commence ; son Chevalier (personnage 1) va de 10 à
// 16 avec un 6 et tombe dans la Fosse cachée en case 16 par la place 3.

declare(strict_types=1);

use Ludo\Checks\CardInvariants;
use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Checks\TrapSetup;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameStatus;

/** La place 1 tombe dans la Fosse de la place 3 ; $pawns en plus pour les autres places. */
$fallen = function (array $seats, array $pawns = [], array $hand = []) {
    $table = TrapSetup::place(new Table([1 => [null, 10, null, null]] + $pawns, $seats), [[3, 'pitTrap', 16]]);

    foreach ($hand as $card) {
        $table->setCards([1 => [$card]])->card($card);
    }

    return $table->roll(6)->move(1);
};

/** [type, joueur] de chaque événement de la dernière action. */
$summary = fn (Table $table): array => array_map(fn (GameEvent $e) => [$e->type->value, $e->playerId], $table->events);

return [
    'Fosse : le prochain tour de la victime est sauté, sans pioche ni minuteur' => function (Checker $check) use ($fallen, $summary): void {
        $table = $fallen([1, 2, 3]);
        $check->same([2, true], [$table->activeSeat(), $table->state->players[1]->skipNext], 'main à la place 2');
        $hand = $table->hand(1);
        $table->roll(1);
        $table->nowMs += 5_000;
        $table->roll(1);
        $check->same([['rolled', 30], ['turnSkipped', 10], ['cardDrawn', 20]], $summary($table), 'tour de la place 1 sauté');
        $check->same([2, false, $hand], [$table->activeSeat(), $table->state->players[1]->skipNext, $table->hand(1)], 'sans pioche');
        $check->same($table->nowMs + 60_000, $table->state->turn->deadlineMs, 'minuteur neuf pour la place 2');
        $table->roll(1)->roll(1);
        $check->same([['rolled', 30], ['cardDrawn', 10]], $summary($table), 'au tour suivant, la place 1 rejoue');
    },
    'À 2 joueurs : le tour de la victime est sauté, l\'autre rejoue' => function (Checker $check) use ($fallen, $summary): void {
        $table = $fallen([1, 3])->roll(1);
        $check->same([['rolled', 30], ['turnSkipped', 10], ['cardDrawn', 30]], $summary($table), 'la place 3 rejoue');
        $table->roll(1);
        $check->same([['rolled', 30], ['cardDrawn', 10]], $summary($table), 'puis la place 1');
    },
    'Sprint double en attente : c\'est le tour en plus qui est sauté' => function (Checker $check) use ($fallen, $summary): void {
        $table = $fallen([1, 3], [], ['doubleSprint']);
        $check->same(
            [['moved', 10], ['trapTriggered', 10], ['bonusTurn', 10], ['turnSkipped', 10], ['cardDrawn', 30]],
            $summary($table),
            'tour en plus commencé puis sauté',
        );
        $check->same([3, false], [$table->activeSeat(), $table->state->players[1]->skipNext], 'main à la place 3');
        $table->roll(1);
        $check->same([['rolled', 30], ['cardDrawn', 10]], $summary($table), 'le tour normal de la place 1 suit');
    },
    'Un Lancer maudit reste pendant le tour sauté' => function (Checker $check) use ($fallen): void {
        $table = $fallen([1, 3]);
        $table->setCards([3 => ['cursedRoll']])->card('cursedRoll', null, 1)->roll(1);
        $check->same([3, true], [$table->activeSeat(), $table->state->players[1]->cursed], 'toujours maudit');
        $table->roll(1)->roll(6);
        $check->same([3, true], [$table->events[0]->data['face'], $table->events[0]->data['cursed']], '6 maudit devient 3');
    },
    'Deux victimes : chacune saute son tour' => function (Checker $check) use ($summary): void {
        // La place 3 tombe à son tour dans la Fosse de la place 1, en case 36 (progress 8).
        $table = TrapSetup::place(new Table([1 => [null, 10, null, null], 3 => [null, 2, null, null]], [1, 3]), [
            [3, 'pitTrap', 16], [1, 'pitTrap', 36],
        ]);
        $table->roll(6)->move(1)->roll(6)->move(1);
        $check->same(
            [['moved', 30], ['trapTriggered', 30], ['turnSkipped', 10], ['turnSkipped', 30], ['cardDrawn', 10]],
            $summary($table),
            'deux tours sautés de suite',
        );
        $check->same([1, false, false], [$table->activeSeat(), $table->state->players[1]->skipNext, $table->state->players[3]->skipNext], 'puis la place 1');
    },
    'Temps écoulé : le tour de la victime est sauté aussi' => function (Checker $check) use ($fallen, $summary): void {
        $table = $fallen([1, 3]);
        $table->nowMs = $table->state->turn->deadlineMs;
        $table->expire();
        $check->same([['timedOut', 30], ['turnSkipped', 10], ['cardDrawn', 30]], $summary($table), 'événements');
    },
    'Victime partie avant son tour sauté : plus rien à sauter' => function (Checker $check) use ($fallen, $summary): void {
        $table = $fallen([1, 2, 3])->leave(1);
        $check->same([['left', 10]], $summary($table), 'départ');
        $table->roll(1)->roll(1);
        $check->same([['rolled', 30], ['cardDrawn', 20]], $summary($table), 'la place 1 n\'a plus de tour');
    },
    'Plus que la victime en jeu : la partie se termine' => function (Checker $check) use ($fallen, $summary): void {
        $table = $fallen([1, 3])->leave(3);
        $check->same([['left', 30], ['gameOver', 10]], $summary($table), 'fin de partie');
        $check->same([GameStatus::Finished, [1 => 1, 3 => 2]], [$table->state->status, $table->ranks()], 'classement');
    },
    'Poseur parti : ses pièges disparaissent sans événement, cartes à la défausse' => function (Checker $check) use ($summary): void {
        $table = new Table([], [1, 2, 3]);
        $table->setCards([1 => ['pitTrap', ...array_slice($table->hand(1), 1)]])->card('pitTrap', square: 20)->roll(1);
        $hand = $table->hand(1);
        $table->leave(1);
        $check->same([['left', 10]], $summary($table), 'aucun événement de piège');
        $check->same([[], [...$hand, 'pitTrap']], [$table->state->traps, array_map(fn ($c) => $c->value, $table->state->discard)], 'à la défausse');
        $check->same(15, $table->cardTotal(), 'aucune carte perdue');
    },
    'Poseur classé : ses pièges disparaissent sans événement, cartes à la défausse' => function (Checker $check) use ($summary): void {
        $table = new Table([1 => [59, 60, 60, 60]], [1, 2, 3]);
        $table->setCards([1 => ['spikeTrap', ...array_slice($table->hand(1), 1)]])->card('spikeTrap', square: 20);
        $table->roll(6)->move(0);
        $check->same([['moved', 10], ['finished', 10], ['cardDrawn', 20]], $summary($table), 'aucun événement de piège');
        $check->same([[], 'spikeTrap', 15], [$table->state->traps, end($table->state->discard)->value, $table->cardTotal()], 'à la défausse');
    },
    'Partie lancée avant les pièges : ses 11 cartes suffisent' => function (Checker $check): void {
        // Comme après la migration de l'étape 3 : mains vides, 11 cartes dans la défausse.
        $old = ['loadedDice', 'loadedDice', 'loadedDice', 'doubleSprint', 'doubleSprint', 'cursedRoll', 'cursedRoll', 'cursedRoll',
            'forcePush', 'forcePush', 'forcePush'];
        $table = (new Table([], [1, 3]))->setCards([1 => [], 3 => []], [], $old);
        $invariants = new CardInvariants($check);

        for ($turn = 0; $turn < 6; $turn++) {
            $table->roll(1);
            $invariants->cardsKept($table->state, oldGame: true);
        }

        $check->same([11, []], [$table->cardTotal(), $table->state->traps], '11 cartes, aucun piège');
    },
];
