<?php

// Arrivée comme aux petits chevaux : entrée exacte dans le couloir, recul si on
// va trop loin, puis case par case avec le numéro de la case suivante. Les cas
// généraux utilisent le Mage (personnage 2) : le Cheval a les siens dans trot.php.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\RuleException;

// Case atteinte depuis chaque position, avec un 1, 2, 3, 4, 5 puis 6. Tout est
// écrit à la main, d'après docs/api.md ; null = ce personnage ne peut pas bouger.
$destinations = [
    49 => [50, 51, 52, 53, 54, 55],
    50 => [51, 52, 53, 54, 55, 52],
    51 => [52, 53, 54, 55, 52, 51],
    52 => [53, 54, 55, 52, 51, 50],
    53 => [54, 55, 52, 51, 50, 49],
    54 => [55, 52, 51, 50, 49, 48],
    55 => [null, 56, null, null, null, null],
    56 => [null, null, 57, null, null, null],
    57 => [null, null, null, 58, null, null],
    58 => [null, null, null, null, 59, null],
    59 => [null, null, null, null, null, 60],
    60 => [null, null, null, null, null, null],
];

// Faces qui font reculer, pour chaque position ; partout ailleurs, aucun recul.
$bouncingFaces = [50 => [6], 51 => [5, 6], 52 => [4, 5, 6], 53 => [3, 4, 5, 6], 54 => [2, 3, 4, 5, 6]];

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
    'Positions 49 à 60, avec les 6 faces' => function (Checker $check) use ($destinations, $bouncingFaces): void {
        foreach ($destinations as $from => $row) {
            foreach ($row as $index => $to) {
                $face = $index + 1;
                $case = "$from avec un $face";
                $table = (new Table([1 => [null, 10, $from, null]]))->roll($face);
                $check->same($to !== null, in_array(2, $table->movable(), true), "$case : jouable");

                if ($to === null) {
                    $check->refused('ILLEGAL_MOVE', fn () => $table->move(2));
                    continue;
                }

                $table->move(2);
                $check->same($to, $table->pawns(1)[2], "$case : position");
                $check->same([
                    'pawn' => 2,
                    'from' => $from,
                    'to' => $to,
                    'bounced' => in_array($face, $bouncingFaces[$from] ?? [], true),
                    'trot' => false,
                    'shadow' => false,
                    'jump' => false,
                    'captured' => [],
                    'resisted' => [],
                    'arrived' => $from === 59,
                    'extraRoll' => $face === 6,
                ], $table->events[0]->data, "$case : événement");
            }
        }
    },
    'Loin du couloir, jamais de recul' => function (Checker $check): void {
        foreach ([[null, 6, 0], [0, 6, 6], [10, 5, 15], [48, 6, 54]] as [$from, $face, $to]) {
            $table = (new Table([1 => [null, null, $from, null]]))->roll($face)->move(2);
            $check->same($to, $table->pawns(1)[2], 'position');
            $check->same(false, $table->events[0]->data['bounced'], 'recul');
        }
    },
    'Message de refus : il donne la face attendue' => function (Checker $check) use ($refusal): void {
        foreach ([55 => 2, 56 => 3, 57 => 4, 58 => 5] as $progress => $face) {
            $expected = "ILLEGAL_MOVE Il faut un $face pour avancer à la case $face.";
            $check->same($expected, $refusal($progress, 1), "position $progress");
        }
        $check->same('ILLEGAL_MOVE Il faut un 6 pour arriver à la case 6.', $refusal(59, 1), 'case 5');
        $check->same('ILLEGAL_MOVE Ce personnage est déjà arrivé.', $refusal(60, 6), 'arrivé');
        $check->same("ILLEGAL_MOVE Il faut un 6 pour sortir ce personnage de l'écurie.", $refusal(null, 5), 'écurie');
    },
    'Retour sur sa propre case (51 avec un 6) : déplacement valable, puis relance' => function (Checker $check): void {
        $table = (new Table([1 => [51, 51, 60, 60]]))->roll(6);
        $check->same([0, 1], $table->movable(), 'personnages jouables');
        $table->move(0);
        $check->same([51, 51, 60, 60], $table->pawns(1), 'personnages');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'le même joueur relance');
    },
    'Après un recul, capture sur la case finale seulement' => function (Checker $check): void {
        // 52 avec un 6 : 53, 54, puis 53, 52, 51, 50. Place 2 (départ en 14) :
        // 36 = case 50, 37 = case 51 (étoile), 39 = case 53, 40 = case 54.
        $table = (new Table([1 => [52, null, null, null], 2 => [36, 37, 39, 40]]))->roll(6)->move(0);
        $check->same(50, $table->pawns(1)[0], 'position');
        $check->same([['playerId' => 20, 'pawn' => 0]], $table->events[0]->data['captured'], 'captures');
        $check->same([null, 37, 39, 40], $table->pawns(2), 'joueur 2');
    },
    'Recul sur une case protégée : pas de capture' => function (Checker $check): void {
        // 52 avec un 5 : recul jusqu'à l'étoile de la case 51 (place 2 en 37).
        $table = (new Table([1 => [52, null, null, null], 2 => [37, null, null, null]]))->roll(5)->move(0);
        $check->same(51, $table->pawns(1)[0], 'position');
        $check->true($table->events[0]->data['bounced'], 'recul');
        $check->same([], $table->events[0]->data['captured'], 'captures');
        $check->same(37, $table->pawns(2)[0], 'adversaire');
    },
    'Aucun personnage ne peut bouger : la main passe' => function (Checker $check): void {
        $table = (new Table([1 => [55, 55, 56, 60]]))->roll(4);
        $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement');
        $check->same([2, 'roll'], [$table->activeSeat(), $table->step()], 'joueur suivant');
    },
    '6 sans déplacement possible dans le couloir : relance' => function (Checker $check): void {
        $table = (new Table([1 => [55, 56, 57, 60]]))->roll(6);
        $check->true($table->events[0]->data['noMovePossible'], 'aucun déplacement');
        $check->true($table->events[0]->data['extraRoll'], 'relance');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'même joueur');
        $table->roll(2);
        $check->same([0], $table->movable(), 'un 2 fait avancer le premier');
    },
    'Seul personnage jouable, juste devant : il entre avec un 1, sinon il est obligé de reculer' => function (
        Checker $check,
    ): void {
        $table = (new Table([1 => [54, null, 56, 60]]))->roll(1);
        $check->same([0], $table->movable(), 'avec un 1');
        $table = (new Table([1 => [54, null, 56, 60]]))->roll(5);
        $check->same([0], $table->movable(), 'avec un 5');
        $check->same([1, 'move'], [$table->activeSeat(), $table->step()], 'il doit jouer');
        $table->move(0);
        $check->same(49, $table->pawns(1)[0], 'recul de 5');
        $check->true($table->events[0]->data['bounced'], 'recul annoncé');
    },
    'Juste devant, avec un autre personnage jouable : le joueur choisit' => function (Checker $check): void {
        $table = (new Table([1 => [54, 10, 56, 60]]))->roll(5);
        $check->same([0, 1], $table->movable(), 'reculer ou avancer');
        $table->move(1);
        $check->same([54, 15, 56, 60], $table->pawns(1), 'le premier reste devant');
    },
];
