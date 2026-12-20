<?php

// Vue filtrée la nuit (règle 33 et « Information cachée » de docs/api.md) : aucun
// joueur ne reçoit la position d'un personnage adverse du circuit ou d'un couloir.
// L'écurie et l'arrivée restent visibles. Joueur de la place n : identifiant n × 10.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\NightInvariants;
use Ludo\Checks\NightSetup;
use Ludo\Checks\RandomStarts;
use Ludo\Checks\Table;
use Random\Engine\Mt19937;
use Random\Randomizer;

/** [progress, shielded, hidden] de chaque personnage d'une place, vus par une autre. */
$seen = fn (array $view, int $seat): array => array_map(
    fn (array $pawn) => [$pawn['progress'], $pawn['shielded'], $pawn['hidden']],
    $view['players'][array_search($seat * 10, array_column($view['players'], 'id'), true)]['pawns'],
);

// Place 1 : écurie, circuit, couloir, arrivée. Place 3 : pareil, Mage sur une étoile (case 23 = progress 51).
$pawns = [1 => [null, 20, 57, 60], 3 => [null, 52, 51, 60]];

return [
    'La nuit : ses personnages visibles, ceux des adversaires cachés sauf écurie et arrivée' => function (Checker $check) use ($seen, $pawns): void {
        $table = NightSetup::at(new Table($pawns, [1, 3]));
        $view = NightSetup::viewOf($table, 1);
        $check->same([[null, false, false], [20, false, false], [57, false, false], [60, false, false]], $seen($view, 1), 'les siens');
        $check->same([[null, false, false], [null, false, true], [null, false, true], [60, false, false]], $seen($view, 3), 'les adversaires');
        $check->same([[null, false, true], [52, true, false]], [$seen(NightSetup::viewOf($table, 3), 1)[1], $seen(NightSetup::viewOf($table, 3), 3)[1]], 'vu par la place 3');
        $check->same(['phase' => 'night', 'round' => 6, 'roundsLeft' => 2], $view['clock'], 'horloge');
    },
    'Le jour : rien de caché' => function (Checker $check) use ($seen, $pawns): void {
        $view = NightSetup::viewOf(new Table($pawns, [1, 3]), 1);
        $check->same([[null, false, false], [52, true, false], [51, true, false], [60, false, false]], $seen($view, 3), 'les adversaires');
        $check->same(['phase' => 'day', 'round' => 1, 'roundsLeft' => 5], $view['clock'], 'horloge');
    },
    'La nuit : déplacements et pouvoirs montrés au seul joueur actif' => function (Checker $check): void {
        $table = NightSetup::at(new Table([1 => [null, 20, 10, null], 3 => [41, null, null, null]], [1, 3]))->roll(3);
        $active = NightSetup::viewOf($table, 1)['turn'];
        $other = NightSetup::viewOf($table, 3)['turn'];
        $check->same([[1, 23], [2, 13]], array_map(fn ($move) => [$move['pawn'], $move['to']], $active['moves']), 'joueur actif');
        $check->same([[], []], array_column($active['moves'], 'captured'), 'aucune capture annoncée');
        $check->same([[], [], 10, 'move'], [$other['moves'], $other['powers'], $other['playerId'], $other['step']], 'les autres');
        $day = (new Table([1 => [null, 20, 10, null], 3 => [41, null, null, null]], [1, 3]))->roll(3);
        $check->same([2, 2], [count(NightSetup::viewOf($day, 3)['turn']['moves']), count(NightSetup::viewOf($day, 1)['turn']['moves'])], 'de jour, tout le monde');
    },
    'Partie finie pendant la nuit : tout redevient visible' => function (Checker $check) use ($seen): void {
        $table = NightSetup::at(new Table([1 => [60, 60, 60, 59], 3 => [null, 30, null, null]], [1, 3]))->roll(6)->move(3);
        $view = NightSetup::viewOf($table, 1);
        $check->same(['finished', null], [$view['status'], $view['clock']], 'partie finie');
        $check->same([30, false, false], $seen($view, 3)[1], 'position adverse');
    },
    'Vue identique quelle que soit la position des adversaires cachés' => function (Checker $check): void {
        $random = new Randomizer(new Mt19937(19));
        $invariants = new NightInvariants($check);

        foreach (range(1, 40) as $round) {
            $seats = [[1, 3], [1, 2, 3], [1, 2, 3, 4]][$round % 3];
            $table = NightSetup::at(new Table(RandomStarts::clustered($random, $seats), $seats, $round));
            $table->setCards([$table->activeSeat() => ['pitTrap', 'cursedRoll', 'forcePush', 'loadedDice']]);
            $invariants->noLeak($table->state, $random);

            if ($round % 2 === 0) {
                $table->roll($random->getInt(1, 6));
                $invariants->noLeak($table->state, $random);
            }
        }
    },
];
