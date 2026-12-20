<?php

// Parties complètes jouées au hasard, avec des départs au hasard. Le classement
// attendu est calculé à part, sans utiliser celui du moteur. Les graines rendent
// chaque partie reproductible.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\RoundModel;
use Ludo\Checks\Table;
use Ludo\Rules\GameStatus;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 300; // pour chaque nombre de joueurs
$maxActions = 20_000;

/** Une action au hasard du joueur actif. */
$playOnce = function (Table $table, Randomizer $random): void {
    if ($random->getInt(1, 50) === 1) {
        $table->nowMs = $table->state->turn->deadlineMs;
        $table->expire();
    } elseif ($table->step() === 'roll') {
        $table->roll($random->getInt(1, 6));
    } else {
        $movable = $table->movable();
        $table->move($movable[$random->getInt(0, count($movable) - 1)]);
    }
};

$cases = [];

foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
    $playerCount = count($seats);
    $title = "$gameCount parties avec des départs au hasard, à $playerCount joueurs";
    $cases[$title] = function (Checker $check) use ($playOnce, $gameCount, $maxActions, $seats, $playerCount): void {
        $totals = [
            'partis pendant leur tour' => 0,
            'partis hors de leur tour' => 0,
            'partis déjà classés' => 0,
            'finies sans départ' => 0,
            'finies par un départ' => 0,
            'finies par une arrivée' => 0,
        ];

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            $table = new Table([], $seats);
            $present = $seats;
            $expected = array_fill_keys($seats, null);
            [$bestFree, $lastFree] = [1, $playerCount];
            // D'une partie à l'autre, les départs sont rares ou fréquents.
            $departureOdds = [20, 300, 3000][$seed % 3];
            $actions = 0;
            // Les tours complets se recomptent aussi quand des joueurs partent.
            $rounds = new RoundModel($check);

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");
                $active = $table->activeSeat();
                $stateBefore = $table->state;
                // Un départ plus probable une fois un joueur classé : il peut partir aussi.
                $odds = $bestFree > 1 ? min($departureOdds, 100) : $departureOdds;
                $isDeparture = $present !== [] && $random->getInt(1, $odds) === 1;

                if ($isDeparture) {
                    $index = $random->getInt(0, count($present) - 1);
                    [$leaver] = array_splice($present, $index, 1);
                    $before = serialize($table->state->turn);
                    $table->leave($leaver);

                    if ($expected[$leaver] !== null) {
                        $totals['partis déjà classés']++;
                    } else {
                        $expected[$leaver] = $lastFree--;
                        $totals[$leaver === $active ? 'partis pendant leur tour' : 'partis hors de leur tour']++;
                        $check->same([null, null, null, null], $table->pawns($leaver), 'personnages retirés');
                    }

                    if ($leaver !== $active && $table->state->turn !== null) {
                        $check->same($before, serialize($table->state->turn), 'tour en cours inchangé');
                    }
                } else {
                    $playOnce($table, $random);

                    if (in_array('finished', $table->eventTypes(), true)) {
                        $expected[$active] = $bestFree++;
                    }
                }

                $rounds->afterAction($stateBefore, $table);

                // Il ne reste qu'une place libre : elle va au dernier joueur.
                if ($bestFree === $lastFree) {
                    $expected[array_search(null, $expected, true)] = $bestFree;
                    $check->same(GameStatus::Finished, $table->state->status, 'partie finie');
                    $check->same('gameOver', $table->eventTypes()[count($table->events) - 1], 'dernier événement');
                    $winner = array_search(1, $expected, true) * 10;
                    $check->same($winner, $table->events[count($table->events) - 1]->playerId, 'vainqueur');
                    $totals[$isDeparture ? 'finies par un départ' : 'finies par une arrivée']++;
                } else {
                    $check->same(GameStatus::Playing, $table->state->status, 'partie en cours');
                    $player = $table->state->activePlayer();
                    $check->same([null, false], [$player->rank, $player->left], 'joueur actif : présent et non classé');
                }

                $check->same($expected, $table->ranks(), "classement de la partie $seed");
            }

            $ranks = $table->ranks();
            sort($ranks);
            $check->same(range(1, $playerCount), $ranks, "rangs 1 à $playerCount, partie $seed");
            $totals['finies sans départ'] += (int) ($present === $seats);
        }

        // La simulation n'a de valeur que si elle passe par tous les cas. À deux,
        // la première arrivée termine la partie : personne ne part déjà classé.
        foreach ($totals as $name => $count) {
            $isImpossible = $playerCount === 2 && $name === 'partis déjà classés';
            $check->same(!$isImpossible, $count > 0, "au moins un cas « $name »");
        }

        echo '          ', json_encode($totals, JSON_UNESCAPED_UNICODE), PHP_EOL;
    };
}

return $cases;
