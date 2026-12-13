<?php

// Arrivée comme aux petits chevaux : entrée exacte dans le couloir, recul si on
// va trop loin, puis case par case avec le numéro de la case suivante.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\RuleException;

// Case atteinte depuis chaque position, avec un 1, 2, 3, 4, 5 puis 6. Tout est
// écrit à la main, d'après docs/api.md ; null = ce personnage ne peut pas bouger.
$destinations = [
    45 => [46, 47, 48, 49, 50, 51],
    46 => [47, 48, 49, 50, 51, 48],
    47 => [48, 49, 50, 51, 48, 47],
    48 => [49, 50, 51, 48, 47, 46],
    49 => [50, 51, 48, 47, 46, 45],
    50 => [51, 48, 47, 46, 45, 44],
    51 => [null, 52, null, null, null, null],
    52 => [null, null, 53, null, null, null],
    53 => [null, null, null, 54, null, null],
    54 => [null, null, null, null, 55, null],
    55 => [null, null, null, null, null, 56],
    56 => [null, null, null, null, null, null],
];

// Faces qui font reculer, pour chaque position ; partout ailleurs, aucun recul.
$bouncingFaces = [46 => [6], 47 => [5, 6], 48 => [4, 5, 6], 49 => [3, 4, 5, 6], 50 => [2, 3, 4, 5, 6]];

/** Message reçu quand le personnage 0, à cette position, essaie de jouer cette face. */
$refusal = function (?int $progress, int $face): string {
    // Le personnage 1 peut toujours jouer : le moteur attend donc un choix.
    $table = (new Table([1 => [$progress, 10, null, null]]))->roll($face);

    try {
        $table->move(0);
    } catch (RuleException $exception) {
        return $exception->ruleCode . ' ' . $exception->getMessage();
    }

    return 'déplacement accepté';
};

return [
    'Positions 45 à 56, avec les 6 faces' => function (Checker $check) use ($destinations, $bouncingFaces): void {
        foreach ($destinations as $from => $row) {
            foreach ($row as $index => $to) {
                $face = $index + 1;
                $case = "$from avec un $face";
                $table = (new Table([1 => [$from, 10, null, null]]))->roll($face);
                $check->same($to !== null, in_array(0, $table->state->movablePawns(), true), "$case : jouable");

                if ($to === null) {
                    $check->refused('ILLEGAL_MOVE', fn () => $table->move(0));
                    continue;
                }

                $table->move(0);
                $check->same($to, $table->pawns(1)[0], "$case : position");
                $check->same([
                    'pawn' => 0,
                    'from' => $from,
                    'to' => $to,
                    'bounced' => in_array($face, $bouncingFaces[$from] ?? [], true),
                    'captured' => [],
                    'arrived' => $from === 55,
                ], $table->events[0]->data, "$case : événement");
            }
        }
    },
    'Loin du couloir, jamais de recul' => function (Checker $check): void {
        foreach ([[null, 6, 0], [0, 6, 6], [10, 5, 15], [44, 6, 50]] as [$from, $face, $to]) {
            $table = (new Table([1 => [$from, null, null, null]]))->roll($face)->move(0);
            $check->same($to, $table->pawns(1)[0], 'position');
            $check->same(false, $table->events[0]->data['bounced'], 'recul');
        }
    },
    'Message de refus : il donne la face attendue' => function (Checker $check) use ($refusal): void {
        foreach ([51 => 2, 52 => 3, 53 => 4, 54 => 5] as $progress => $face) {
            $expected = "ILLEGAL_MOVE Il faut un $face pour avancer à la case $face.";
            $check->same($expected, $refusal($progress, 1), "position $progress");
        }
        $check->same('ILLEGAL_MOVE Il faut un 6 pour arriver au centre.', $refusal(55, 1), 'case 5');
        $check->same('ILLEGAL_MOVE Ce personnage est déjà arrivé.', $refusal(56, 6), 'arrivé');
        $check->same("ILLEGAL_MOVE Il faut un 6 pour sortir ce personnage de l'écurie.", $refusal(null, 5), 'écurie');
    },
    'Retour sur sa propre case (47 avec un 6) : déplacement valable, puis relance' => function (Checker $check): void {
        $table = (new Table([1 => [47, 47, 56, 56]]))->roll(6);
        $check->same([0, 1], $table->state->movablePawns(), 'personnages jouables');
        $table->move(0);
        $check->same([47, 47, 56, 56], $table->pawns(1), 'personnages');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'le même joueur relance');
    },
    'Après un recul, capture sur la case finale seulement' => function (Checker $check): void {
        // 48 avec un 6 : 49, 50, puis 49, 48, 47, 46. Place 2 (départ en 13) :
        // 33 = case 46, 34 = case 47 (étoile), 36 = case 49, 37 = case 50.
        $table = (new Table([1 => [48, null, null, null], 2 => [33, 34, 36, 37]]))->roll(6)->move(0);
        $check->same(46, $table->pawns(1)[0], 'position');
        $check->same([['playerId' => 20, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([null, 34, 36, 37], $table->pawns(2), 'joueur 2');
    },
    'Recul sur une case protégée : pas de capture' => function (Checker $check): void {
        // 48 avec un 5 : recul jusqu'à l'étoile de la case 47 (place 2 en 34).
        $table = (new Table([1 => [48, null, null, null], 2 => [34, null, null, null]]))->roll(5)->move(0);
        $check->same(47, $table->pawns(1)[0], 'position');
        $check->true($table->events[0]->data['bounced'], 'recul');
        $check->same([], $table->events[0]->data['captured'], 'captures');
        $check->same(34, $table->pawns(2)[0], 'adversaire');
    },
    'Aucun personnage ne peut bouger : la main passe' => function (Checker $check): void {
        $table = (new Table([1 => [51, 51, 52, 56]]))->roll(4);
        $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement');
        $check->same([2, 'roll'], [$table->activeSeat(), $table->step()], 'joueur suivant');
    },
    '6 sans déplacement possible dans le couloir : relance' => function (Checker $check): void {
        $table = (new Table([1 => [51, 52, 53, 56]]))->roll(6);
        $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement');
        $check->true($table->events[0]->data['extraRoll'], 'relance');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'même joueur');
        $table->roll(2);
        $check->same([0], $table->state->movablePawns(), 'un 2 fait avancer le premier');
    },
    'Seul personnage jouable, juste devant : il entre avec un 1, sinon il est obligé de reculer' => function (
        Checker $check,
    ): void {
        $table = (new Table([1 => [50, null, 52, 56]]))->roll(1);
        $check->same([0], $table->state->movablePawns(), 'avec un 1');
        $table = (new Table([1 => [50, null, 52, 56]]))->roll(5);
        $check->same([0], $table->state->movablePawns(), 'avec un 5');
        $check->same([1, 'move'], [$table->activeSeat(), $table->step()], 'il doit jouer');
        $table->move(0);
        $check->same(45, $table->pawns(1)[0], 'recul de 5');
        $check->true($table->events[0]->data['bounced'], 'recul annoncé');
    },
    'Juste devant, avec un autre personnage jouable : le joueur choisit' => function (Checker $check): void {
        $table = (new Table([1 => [50, 10, 52, 56]]))->roll(5);
        $check->same([0, 1], $table->state->movablePawns(), 'reculer ou avancer');
        $table->move(1);
        $check->same([50, 15, 52, 56], $table->pawns(1), 'le premier reste devant');
    },
];
