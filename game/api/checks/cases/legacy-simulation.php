<?php

// Parties commencées avant les blocages : elles peuvent avoir 3 ou 4 personnages
// d'un même joueur sur une case. Elles doivent continuer, et se terminer.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\GameInvariants;
use Ludo\Checks\Table;
use Ludo\Rules\GameStatus;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 200; // pour chaque nombre de joueurs
$maxActions = 20_000;

/** Positions au hasard avec une pile : 3 ou 4 personnages sur une case du circuit. */
$stack = function (Randomizer $random): array {
    $pawns = array_fill(0, 4, $random->getInt(0, 54));
    $alone = $random->getInt(0, 4); // 4 : aucun, les quatre sont ensemble

    if ($alone < 4) {
        $pawns[$alone] = $random->getInt(0, 1) === 1 ? null : $random->getInt(0, 60);
    }

    return $pawns;
};

$cases = [];

foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
    $playerCount = count($seats);
    $title = "$gameCount parties avec des piles de 3 ou 4, à $playerCount joueurs";
    $cases[$title] = function (Checker $check) use ($stack, $gameCount, $maxActions, $seats, $playerCount): void {
        $invariants = new GameInvariants($check);

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            $positions = [];

            foreach ($seats as $seat) {
                $positions[$seat] = $stack($random);
            }

            $table = new Table($positions, $seats);
            $actions = 0;

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");
                $invariants->someoneCanMove($table->state);

                if ($table->step() === 'roll') {
                    $table->roll($random->getInt(1, 6));
                    continue;
                }

                $before = $table->state;
                $movable = $table->movable();
                $table->move($movable[$random->getInt(0, count($movable) - 1)]);
                // Contrôle aussi qu'aucune pile ne grandit : 2 au plus à l'arrivée.
                $invariants->validMove($before, $table);
            }

            $ranks = $table->ranks();
            sort($ranks);
            $check->same(range(1, $playerCount), $ranks, "classement de la partie $seed");
        }
    };
}

return $cases;
