<?php

// Parties complètes jouées au hasard : à chaque instant, les règles doivent être
// respectées (voir aussi GameInvariants). Les graines rendent chaque partie
// reproductible : un échec se rejoue à l'identique.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\GameInvariants;
use Ludo\Checks\NightInvariants;
use Ludo\Checks\RoundModel;
use Ludo\Checks\Table;
use Ludo\Rules\Board;
use Ludo\Rules\GameStatus;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 300; // pour chaque nombre de joueurs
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

        foreach ($player->pawns as $pawn => $progress) {
            $check->true($progress === null || ($progress >= 0 && $progress <= 60), 'progress valide');
            $square = Board::circuitSquare($seat, $progress);

            // Le Chevalier (1) peut partager une case : il ne compte pas ici.
            if ($square !== null && !Board::isSafeSquare($square) && $pawn !== 1) {
                $camps[$square][$seat] = true;
            }
        }
    }

    foreach ($camps as $square => $seats) {
        $check->same(1, count($seats), "nombre de camps sur la case non protégée $square, hors Chevaliers");
    }

    $check->same(count($ranks), count(array_unique($ranks)), 'rangs tous différents');

    if ($table->state->status === GameStatus::Playing) {
        $check->same(null, $table->state->activePlayer()->rank, 'rang du joueur actif');
        $check->same($table->step() === 'move', $table->movable() !== [], 'choix possible pendant « move »');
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
        $invariants = new GameInvariants($check);
        $nights = new NightInvariants($check);
        $totals = [
            'rolled' => 0, 'moved' => 0, 'bounced' => 0, 'trot' => 0, 'jump' => 0, 'captured' => 0, 'resisted' => 0,
            'timedOut' => 0, 'turnCancelled' => 0, 'relances après capture' => 0,
        ];
        $winners = [];

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            $table = new Table([], $seats);
            $actions = 0;
            $rounds = new RoundModel($check);

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");
                $stateBefore = $table->state;

                if ($random->getInt(1, 50) === 1) {
                    $table->nowMs = $table->state->turn->deadlineMs;
                    $table->expire();
                    $totals['timedOut']++;
                } elseif ($table->step() === 'roll') {
                    $table->roll($random->getInt(1, 6));
                    $totals['rolled']++;
                    $totals['turnCancelled'] += (int) $table->events[0]->data['turnCancelled'];
                } else {
                    $before = $table->state;
                    $movable = $table->movable();
                    $table->move($movable[$random->getInt(0, count($movable) - 1)]);
                    $invariants->validMove($before, $table);
                    $data = $table->events[0]->data;
                    $totals['moved']++;
                    $totals['bounced'] += (int) $data['bounced'];
                    $totals['trot'] += (int) $data['trot'];
                    $totals['jump'] += (int) $data['jump'];
                    $totals['captured'] += count($data['captured']);
                    $totals['resisted'] += count($data['resisted']);
                    $totals['relances après capture'] += (int) ($data['extraRoll'] && $before->turn->face !== 6);
                }

                $checkInvariants($check, $table);
                $rounds->afterAction($stateBefore, $table);
                $nights->events($stateBefore, $table);
                $invariants->atMostTwoPerSquare($table->state);
                $invariants->someoneCanMove($table->state);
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
        echo '          ', json_encode($totals, JSON_UNESCAPED_UNICODE), PHP_EOL;
        echo '          ', round($totals['rolled'] / $gameCount), ' lancers par partie en moyenne', PHP_EOL;
    };
}

return $cases;
