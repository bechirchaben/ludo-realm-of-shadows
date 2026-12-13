<?php

// Parties complètes jouées au hasard. Les graines rendent chaque partie
// reproductible : un échec se rejoue à l'identique.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\Board;
use Ludo\Rules\GameStatus;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 200; // pour chaque nombre de joueurs
$maxActions = 20_000;

// Ce qui doit être vrai après chaque action, quelle que soit la partie.
$checkInvariants = function (Checker $check, Table $table): void {
    $camps = [];
    $ranks = [];
    // Tous les rangs sauf le dernier demandent d'avoir rentré ses 4 personnages.
    $earnedRanks = range(1, count($table->state->players) - 1);

    foreach ($table->state->players as $seat => $player) {
        $check->same([0, 1, 2, 3], array_keys($player->pawns), 'numéros des personnages');
        $check->same($player->hasFinished(), in_array($player->rank, $earnedRanks, true), 'classé = 4 arrivés');

        if ($player->rank !== null) {
            $ranks[] = $player->rank;
        }

        foreach ($player->pawns as $progress) {
            $check->true($progress === null || ($progress >= 0 && $progress <= 60), 'progress valide');
            $square = Board::circuitSquare($seat, $progress);

            if ($square !== null && !Board::isSafeSquare($square)) {
                $camps[$square][$seat] = true;
            }
        }
    }

    foreach ($camps as $square => $seats) {
        $check->same(1, count($seats), "nombre de camps sur la case non protégée $square");
    }

    $check->same(count($ranks), count(array_unique($ranks)), 'rangs tous différents');

    if ($table->state->status === GameStatus::Playing) {
        $check->same(null, $table->state->activePlayer()->rank, 'rang du joueur actif');
        $check->same($table->step() === 'move', $table->state->movablePawns() !== [], 'choix possible pendant « move »');
        $check->true($table->state->turn->sixesInARow < 3, 'moins de trois 6 en cours');
    }
};

$cases = [];

foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
    $playerCount = count($seats);
    $cases["$gameCount parties complètes au hasard, à $playerCount joueurs"] = function (Checker $check) use (
        $checkInvariants,
        $gameCount,
        $maxActions,
        $seats,
        $playerCount,
    ): void {
        $totals = ['moved' => 0, 'bounced' => 0, 'captured' => 0, 'timedOut' => 0, 'turnCancelled' => 0];
        $winners = [];

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            $table = new Table([], $seats);
            $actions = 0;

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");

                if ($random->getInt(1, 50) === 1) {
                    $table->nowMs = $table->state->turn->deadlineMs;
                    $table->expire();
                    $totals['timedOut']++;
                } elseif ($table->step() === 'roll') {
                    $table->roll($random->getInt(1, 6));
                    $totals['turnCancelled'] += (int) $table->events[0]->data['turnCancelled'];
                } else {
                    $movable = $table->state->movablePawns();
                    $table->move($movable[$random->getInt(0, count($movable) - 1)]);
                    $totals['moved']++;
                    $totals['bounced'] += (int) $table->events[0]->data['bounced'];
                    $totals['captured'] += count($table->events[0]->data['captured']);
                }

                $checkInvariants($check, $table);
            }

            $ranks = $table->ranks();
            $winners[array_search(1, $ranks, true)] = true;
            sort($ranks);
            $check->same(range(1, $playerCount), $ranks, "classement de la partie $seed");
        }

        // La simulation n'a de valeur que si elle passe par tous les cas.
        foreach ($totals as $name => $count) {
            $check->true($count > 0, "au moins un cas « $name »");
        }

        $check->same($playerCount, count($winners), 'nombre de places qui ont gagné au moins une fois');
        echo '          ', json_encode($totals), PHP_EOL;
    };
}

return $cases;
