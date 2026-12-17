<?php

// Blocage : deux personnages d'un même joueur arrêtent les adversaires. Ce que le
// propriétaire du blocage peut faire est dans blockade-limits.php.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;

$onPath = "Un blocage adverse est sur le trajet : on ne peut ni le traverser, ni s'y arrêter.";
$onStart = 'Un blocage adverse est sur votre case de départ : aucun personnage ne peut sortir.';
$allFaces = [1, 2, 3, 4, 5, 6];

/** Faces que le Mage (personnage 2) de la place 1 peut jouer depuis cette position. */
$playable = fn (?int $from, array $opponents): array => array_values(array_filter(
    [1, 2, 3, 4, 5, 6],
    function (int $face) use ($from, $opponents): bool {
        $table = (new Table([1 => [null, null, $from, null]] + $opponents))->roll($face);

        return in_array(2, $table->movable(), true);
    },
));

/** Message reçu quand ce Mage essaie quand même. */
$refusal = function (Checker $check, ?int $from, int $face, array $opponents): string {
    // Le Voleur peut toujours jouer : le moteur attend donc un choix.
    $table = (new Table([1 => [null, null, $from, 1]] + $opponents))->roll($face);
    $message = $table->refusal(2);
    $check->same([[null, null, $from, 1], 'move'], [$table->pawns(1), $table->step()], 'rien ne change');

    return $message;
};

return [
    "Ni s'arrêter, ni traverser : aucune avance partielle" => function (Checker $check) use (
        $playable,
        $refusal,
        $onPath,
        $allFaces,
    ): void {
        // Case 20 : place 2 en 6. Le Mage part de la case 17.
        $blockade = [2 => [6, null, 6, null]];
        $check->same([1, 2], $playable(17, $blockade), 'faces jouables');
        foreach ([3, 4, 5, 6] as $face) {
            $check->same($onPath, $refusal($check, 17, $face, $blockade), "message avec un $face");
        }
        $check->same($allFaces, $playable(21, $blockade), 'une fois le blocage dépassé');
    },
    'Les 6 paires de personnages font un blocage, Chevalier compris' => function (
        Checker $check,
    ) use ($playable): void {
        foreach ([[0, 1], [0, 2], [0, 3], [1, 2], [1, 3], [2, 3]] as [$first, $second]) {
            $pawns = [null, null, null, null];
            $pawns[$first] = $pawns[$second] = 6;
            $check->same([1, 2], $playable(17, [2 => $pawns]), "paire $first et $second");
        }
    },
    'Un adversaire seul, ou deux joueurs différents sur une case, ne bloquent pas' => function (
        Checker $check,
    ) use ($playable, $allFaces): void {
        $check->same($allFaces, $playable(17, [2 => [6, 7, null, null]]), 'adversaires séparés');
        // Case 20 : place 2 en 6, place 3 en 48.
        $mixed = [2 => [6, null, null, null], 3 => [48, null, null, null]];
        $check->same($allFaces, $playable(17, $mixed), 'deux joueurs différents');
        $table = (new Table([1 => [null, null, 17, null]] + $mixed))->roll(3)->move(2);
        $check->same([
            ['playerId' => 20, 'pawn' => 0],
            ['playerId' => 30, 'pawn' => 0],
        ], $table->events[0]->data['captured'], 'les deux sont capturés');
    },
    'Sur une étoile et sur une case de départ, le blocage existe aussi' => function (Checker $check) use (
        $playable,
        $refusal,
        $onPath,
    ): void {
        $check->same([1, 2], $playable(20, [2 => [9, 9, null, null]]), 'étoile de la case 23');
        $check->same([1, 2], $playable(11, [2 => [0, 0, null, null]]), 'départ du propriétaire (case 14)');
        $check->same([1, 2], $playable(25, [2 => [14, 14, null, null]]), "départ d'un autre (case 28)");
        $check->same($onPath, $refusal($check, 20, 3, [2 => [9, 9, null, null]]), 'message');
    },
    "Pendant un recul aussi, même si l'aller est libre" => function (Checker $check) use (
        $playable,
        $refusal,
        $onPath,
    ): void {
        // Mage en 52 ; place 2 en 37 = case 51, derrière lui. Avec un 4, il revient en
        // 52 ; avec un 5, il finirait sur le blocage ; avec un 6, il le traverserait.
        $behind = [2 => [37, 37, null, null]];
        $check->same([1, 2, 3, 4], $playable(52, $behind), 'blocage derrière');
        $check->same($onPath, $refusal($check, 52, 5, $behind), 'arrêt pendant le recul');
        $check->same($onPath, $refusal($check, 52, 6, $behind), 'traversée pendant le recul');
        // Case 54, devant le couloir (place 2 en 40) : l'entrée est fermée.
        $check->same([1], $playable(52, [2 => [40, 40, null, null]]), 'blocage devant le couloir');
        // Depuis la case 54, un 1 fait toujours entrer.
        $check->same([1], $playable(54, [2 => [39, 39, null, null]]), 'blocage en 53');
    },
    "Sur sa case de départ, un blocage adverse empêche de sortir de l'écurie" => function (Checker $check) use (
        $refusal,
        $onStart,
    ): void {
        // Case 0 : place 2 en 42.
        $blockade = [2 => [42, 42, null, null]];
        $check->same($onStart, $refusal($check, null, 6, $blockade), 'message');
        $needsSix = "Il faut un 6 pour sortir ce personnage de l'écurie.";
        $check->same($needsSix, $refusal($check, null, 5, $blockade), 'sans 6');

        // Un 6 sans rien à jouer : relance, comme toujours.
        $table = (new Table($blockade))->roll(6);
        $data = $table->events[0]->data;
        $check->same([true, true], [$data['noMovePossible'], $data['extraRoll']], 'aucun déplacement, relance');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'même joueur');

        $alone = (new Table([2 => [42, 41, null, null]]))->roll(6);
        $check->same([0, 1, 2, 3], $alone->movable(), "un adversaire seul n'empêche rien");
    },
    'Tous ses personnages sont bloqués, sans 6 : la main passe' => function (Checker $check): void {
        // Le Cheval est déjà arrivé : sinon, son Saut d'obstacle passerait ce blocage.
        $table = (new Table([1 => [60, 18, 18, 60], 2 => [5, 5, null, null]]))->roll(4);
        $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement');
        $check->same(2, $table->activeSeat(), 'place active');
    },
    'On peut quitter une case protégée partagée avec un blocage adverse' => function (
        Checker $check,
    ) use ($playable, $allFaces): void {
        $check->same($allFaces, $playable(23, [2 => [9, 9, null, null]]), "depuis l'étoile de la case 23");
    },
    "Dans un couloir ou à l'arrivée, deux personnages ne bloquent personne" => function (
        Checker $check,
    ) use ($playable, $allFaces): void {
        $check->same($allFaces, $playable(54, [2 => [55, 55, 60, 60]]), 'depuis 54');
    },
    'Un joueur qui part ne bloque plus' => function (Checker $check): void {
        $table = (new Table([1 => [null, null, 17, null], 2 => [6, 6, null, null]], [1, 2, 3]))->leave(2);
        $check->same(21, $table->roll(4)->move(2)->pawns(1)[2], 'position');
    },
];
