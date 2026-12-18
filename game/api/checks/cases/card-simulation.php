<?php

// Parties complètes jouées au hasard AVEC les cartes Jour et les pouvoirs : cartes
// et pouvoirs choisis parmi ceux proposés, demandes de carte au hasard (souvent
// illégales). Les cartes proposées sont recalculées à part (CardInvariants), comme
// les pouvoirs (PowerInvariants) et les déplacements (GameInvariants).

declare(strict_types=1);

use Ludo\Checks\CardInvariants;
use Ludo\Checks\Checker;
use Ludo\Checks\GameInvariants;
use Ludo\Checks\PowerInvariants;
use Ludo\Checks\RandomStarts;
use Ludo\Checks\Table;
use Ludo\Rules\Cards\CardOption;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\RuleException;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 150; // pour chaque nombre de joueurs
$maxActions = 20_000;

/**
 * Une carte proposée, tirée au hasard : [nom, face, place visée, personnage visé].
 */
$proposedCard = function (GameState $state, Randomizer $random): array {
    $options = $state->cards();
    $option = $options[$random->getInt(0, count($options) - 1)];
    $target = $option->targets === [] ? null : $option->targets[$random->getInt(0, count($option->targets) - 1)];
    $face = $option->faces === [] ? null : $option->faces[$random->getInt(0, count($option->faces) - 1)];

    return [$option->card->value, $face, $target === null ? null : intdiv($target->playerId, 10), $target?->pawn];
};

/** Cette demande de carte fait-elle partie des cartes proposées ? */
$isOffered = function (GameState $state, array $request): bool {
    [$name, $face, $seat, $pawn] = $request;

    foreach ($state->cards() as $option) {
        if ($option->card->value !== $name) {
            continue;
        }

        foreach ($option->targets as $target) {
            if ([$target->playerId, $target->pawn] === [$seat * 10, $pawn] || ($pawn === null && $target->playerId === $seat * 10)) {
                return true;
            }
        }

        return in_array($face, $option->faces, true) || ($name === 'doubleSprint');
    }

    return false;
};

/** Vérifie la carte qui vient d'être jouée. */
$playedCard = function (Checker $check, PowerInvariants $powers, GameState $before, Table $table, array $request): void {
    [$name, $face, $targetSeat, $targetPawn] = $request;
    $seat = $before->turn->seat;
    $after = $table->state;
    $check->same([['cardPlayed', $seat * 10]], array_map(fn ($e) => [$e->type->value, $e->playerId], $table->events), 'événement');

    $hand = array_map(fn ($card) => $card->value, $before->players[$seat]->hand);
    array_splice($hand, array_search($name, $hand, true), 1);
    $check->same($hand, $table->hand($seat), 'main');
    $check->same([...$before->discard, end($after->discard)], $after->discard, 'défausse');
    $check->same($name, end($after->discard)->value, 'carte défaussée');
    $check->same(
        [$before->turn->step, $before->turn->deadlineMs, false, true],
        [$after->turn->step, $after->turn->deadlineMs, $after->turn->hasRolled, $after->turn->cardPlayed],
        'tour après la carte',
    );

    match ($name) {
        'loadedDice' => $check->same([$face, false], [$after->turn->loadedFace, $after->players[$seat]->cursed], 'Dé pipé'),
        'doubleSprint' => $check->true($after->turn->sprintPending, 'Sprint double en attente'),
        'cursedRoll' => $check->true($after->players[$targetSeat]->cursed, 'adversaire maudit'),
        'forcePush' => (function () use ($check, $powers, $before, $after, $table, $targetSeat, $targetPawn): void {
            $targetTo = max(0, $before->players[$targetSeat]->pawns[$targetPawn] - 2);
            $check->same($targetTo, $after->players[$targetSeat]->pawns[$targetPawn], 'recul de 2');
            $data = $table->events[0]->data;
            $check->same($powers->expectedEncounters($before, $targetSeat, $targetTo), [$data['captured'], $data['resisted']], 'captures');
        })(),
    };
};

$cases = [];

foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
    $playerCount = count($seats);
    $cases["$gameCount parties avec des cartes au hasard, à $playerCount joueurs"] = function (Checker $check) use (
        $gameCount,
        $maxActions,
        $seats,
        $playerCount,
        $proposedCard,
        $isOffered,
        $playedCard,
    ): void {
        $moves = new GameInvariants($check);
        $powers = new PowerInvariants($check);
        $cards = new CardInvariants($check);
        $totals = [
            'loadedDice' => 0, 'doubleSprint' => 0, 'cursedRoll' => 0, 'forcePush' => 0, 'steal' => 0,
            'Dé pipé 6' => 0, 'lancers maudits' => 0, 'maudit : 6 devient 3' => 0, 'tours en plus' => 0,
            'défausse mélangée' => 0, 'captures par la Poussée' => 0, 'cartes après une capture' => 0,
            'pioche sautée (main pleine)' => 0, 'pioche impossible (rien à piocher)' => 0,
            'demandes au hasard acceptées' => 0, 'ILLEGAL_CARD' => 0, 'WRONG_STEP' => 0,
        ];

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            $table = new Table($seed % 2 === 0 ? RandomStarts::clustered($random, $seats) : [], $seats, $seed);
            $cards->cardsKept($table->state);
            $actions = 0;
            $faceLoaded = false;

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");
                $before = $table->state;
                $turn = $before->turn;
                $seat = $turn->seat;
                $cards->sameOptions($before);
                $powers->sameOptions($before);
                $canAct = $turn->step->value === 'roll' && !$turn->hasRolled;
                $dice = $random->getInt(1, 100);

                if ($canAct && $before->cards() !== [] && $dice <= 35) {
                    $request = $proposedCard($before, $random);
                    $table->card(...$request);
                    $playedCard($check, $powers, $before, $table, $request);
                    $totals[$request[0]]++;
                    $totals['captures par la Poussée'] += count($table->events[0]->data['captured'] ?? []);
                } elseif ($canAct && $before->powers() !== [] && $dice <= 50) {
                    $options = $before->powers();
                    $option = $options[$random->getInt(0, count($options) - 1)];
                    $target = $option->targets[$random->getInt(0, count($option->targets) - 1)];
                    $table->power($option->power->value, $option->pawn, intdiv($target->playerId, 10), $target->pawn);
                    $check->same(['powerUsed'], $table->eventTypes(), 'pouvoir');
                    $totals['steal'] += (int) ($option->power->value === 'steal');
                } elseif ($dice <= 56) {
                    // Demande au hasard : acceptée si et seulement si elle est proposée.
                    $name = ['loadedDice', 'doubleSprint', 'cursedRoll', 'forcePush'][$random->getInt(0, 3)];
                    $request = [$name, $random->getInt(-1, 7), $random->getInt(1, 4), $random->getInt(0, 3)];
                    $request = match ($name) {
                        'loadedDice' => [$name, $request[1], null, null],
                        'doubleSprint' => [$name, null, null, null],
                        'cursedRoll' => [$name, null, $request[2], null],
                        'forcePush' => [$name, null, $request[2], $request[3]],
                    };
                    $offered = $isOffered($before, $request);
                    $snapshot = serialize($before);

                    try {
                        $table->card(...$request);
                        $check->true($offered, 'carte acceptée = carte proposée');
                        $playedCard($check, $powers, $before, $table, $request);
                        $totals['demandes au hasard acceptées']++;
                    } catch (RuleException $exception) {
                        $check->same([false, $canAct ? 'ILLEGAL_CARD' : 'WRONG_STEP'], [$offered, $exception->ruleCode], 'refus');
                        $check->same($snapshot, serialize($table->state), 'refus : rien ne change');
                        $totals[$exception->ruleCode]++;
                        // Rien ne s'est passé : les événements de l'action précédente ne comptent plus.
                        $table->events = [];
                    }
                } elseif ($dice <= 58) {
                    $table->nowMs = $turn->deadlineMs;
                    $table->expire();
                } elseif ($turn->step->value === 'roll') {
                    $face = $random->getInt(1, 6);
                    $cursed = $before->players[$seat]->cursed;
                    $expected = $turn->loadedFace ?? ($cursed ? max(1, intdiv($face, 2)) : $face);
                    $table->roll($face);
                    $data = $table->events[0]->data;
                    $check->same(
                        [$expected, $turn->loadedFace !== null, $cursed],
                        [$data['face'], $data['loaded'], $data['cursed']],
                        'lancer avec les cartes',
                    );
                    $faceLoaded = $data['loaded'];
                    $totals['Dé pipé 6'] += (int) ($data['loaded'] && $data['face'] === 6);
                    $totals['lancers maudits'] += (int) $cursed;
                    $totals['maudit : 6 devient 3'] += (int) ($cursed && $face === 6);
                } else {
                    $movable = $table->movable();
                    $table->move($movable[$random->getInt(0, count($movable) - 1)]);
                    $moves->validMove($before, $table, $faceLoaded);
                }

                $after = $table->state;
                $types = $table->eventTypes();
                $cards->cardsKept($after);
                $cards->draws($after, $table->events);
                $moves->someoneCanMove($after);
                $totals['tours en plus'] += (int) in_array('bonusTurn', $types, true);
                $totals['défausse mélangée'] += (int) in_array('deckShuffled', $types, true);
                $totals['cartes après une capture'] += count(array_filter($table->events, fn ($e) => ($e->data['reason'] ?? '') === 'capture'));

                if ($after->turn === null) {
                    continue;
                }

                // Sprint double : jamais pendant le tour en plus ; à la fin du tour,
                // tour en plus si le joueur est encore en jeu, sinon la main passe.
                $check->true(!($after->turn->bonus && $after->turn->sprintPending), 'pas de Sprint pendant le tour en plus');
                $check->true($turn->sprintPending || !in_array('bonusTurn', $types, true), 'tour en plus seulement après un Sprint');
                $isNewTurn = $after->turn->seat !== $seat || in_array('bonusTurn', $types, true);

                if ($isNewTurn && $turn->sprintPending) {
                    $stillIn = $after->players[$seat]->rank === null;
                    $check->same($stillIn, $after->turn->seat === $seat && $after->turn->bonus, 'tour en plus du Sprint double');
                }

                // Nouveau tour sans pioche : main pleine, ou plus rien à piocher.
                $drew = in_array('turn', array_map(fn ($e) => $e->data['reason'] ?? null, $table->events), true);
                if ($isNewTurn && !$drew) {
                    $isFull = count($after->players[$after->turn->seat]->hand) === 4;
                    $isEmpty = $after->deck === [] && $after->discard === [];
                    $check->true($isFull || $isEmpty, 'pas de pioche : main pleine ou rien à piocher');
                    $totals[$isFull ? 'pioche sautée (main pleine)' : 'pioche impossible (rien à piocher)']++;
                }
            }

            $ranks = $table->ranks();
            sort($ranks);
            $check->same(range(1, $playerCount), $ranks, "classement de la partie $seed");
        }

        echo '          ', json_encode($totals, JSON_UNESCAPED_UNICODE), PHP_EOL;

        // La simulation n'a de valeur que si elle passe par tous les cas. À deux, au
        // plus 8 cartes en main : il en reste toujours au moins 3 à piocher.
        foreach ($totals as $name => $count) {
            $isImpossible = $playerCount === 2 && $name === 'pioche impossible (rien à piocher)';
            $check->same(!$isImpossible, $count > 0, "au moins un cas « $name »");
        }
    };
}

return $cases;
