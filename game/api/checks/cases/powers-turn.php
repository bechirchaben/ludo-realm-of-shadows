<?php

// Règle 11 : un seul pouvoir par tour, avant le premier lancer, par un personnage
// du circuit ; distance comptée sur le circuit commun, dans le sens le plus court.
// Les personnages de la place 1 : 0 Cheval, 1 Chevalier, 2 Mage, 3 Voleur.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\SeededRandomness;
use Ludo\Checks\Table;
use Ludo\Rules\GameEngine;
use Ludo\Rules\Powers\Power;

return [
    'Proposés seulement pendant « roll », avant le premier lancer du tour' => function (Checker $check): void {
        // Le Chevalier est en 20 ; le Cheval de la place 2 en 7, donc case 21.
        $table = new Table([1 => [null, 20, null, 30], 2 => [7, null, null, null]]);
        $check->same([[2, 0, 20, 4]], $table->targets('shieldBash'), 'Coup de bouclier proposé');
        $check->same([], $table->targets('swap'), "Mage à l'écurie : pas d'échange");

        $table->roll(6);
        $check->same([], $table->state->powers(), 'pendant « move »');
        $check->refused('WRONG_STEP', fn () => $table->power('shieldBash', 1, 2, 0));

        $table->move(3);
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'relance après le 6');
        $check->same([], $table->state->powers(), 'après une relance');
        $check->refused('WRONG_STEP', fn () => $table->power('shieldBash', 1, 2, 0));
    },
    "Un seul pouvoir par tour ; ni l'étape ni le minuteur ne changent" => function (Checker $check): void {
        $table = new Table([1 => [null, 20, 40, 42], 2 => [7, null, null, null]]);
        $deadline = $table->state->turn->deadlineMs;

        // Échange entre le Mage (40) et le Voleur (42), deux alliés.
        $table->power('swap', 2, 1, 3);
        $check->same([null, 20, 42, 40], $table->pawns(1), 'positions');
        $turn = $table->state->turn;
        $check->same(
            [1, 'roll', $deadline, 0, true, false],
            [$turn->seat, $table->step(), $turn->deadlineMs, $turn->sixesInARow, $turn->powerUsed, $turn->hasRolled],
            'tour après le pouvoir',
        );
        $check->same([], $table->state->powers(), 'plus aucun pouvoir proposé');
        $used = 'Vous avez déjà utilisé un pouvoir pendant ce tour.';
        $check->same($used, $table->powerRefusal('shieldBash', 1, 2, 0), 'deuxième pouvoir');
        $check->same($used, $table->powerRefusal('swap', 2, 1, 3), 'même pouvoir une deuxième fois');

        // Le joueur lance ensuite le dé normalement ; le tour suivant repart à zéro.
        $table->roll(2)->move(1);
        $turn = $table->state->turn;
        $check->same([2, false, false], [$turn->seat, $turn->powerUsed, $turn->hasRolled], 'tour suivant');
    },
    'Un personnage hors du circuit ne peut ni utiliser, ni subir un pouvoir' => function (Checker $check): void {
        $user = 'Le Chevalier doit être sur le circuit pour utiliser son pouvoir.';
        foreach ([null, 55, 59, 60] as $knight) {
            $table = new Table([1 => [null, $knight, null, null], 2 => [7, null, null, null]]);
            $check->same($user, $table->powerRefusal('shieldBash', 1, 2, 0), "Chevalier en $knight");
        }

        $target = "Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée).";
        foreach ([null, 55, 60] as $progress) {
            $table = new Table([1 => [null, 20, 22, null], 2 => [$progress, null, null, null]]);
            $check->same($target, $table->powerRefusal('shieldBash', 1, 2, 0), "adversaire en $progress");
            $check->same($target, $table->powerRefusal('swap', 2, 2, 0), "échange avec un adversaire en $progress");
        }
        $table = new Table([1 => [null, null, 52, 56]]);
        $check->same($target, $table->powerRefusal('swap', 2, 1, 3), 'allié dans le couloir');
        $check->same([], $table->state->powers(), 'rien de proposé');
    },
    'Mauvais personnage, cible inconnue, soi-même' => function (Checker $check): void {
        $table = new Table([1 => [10, 20, 22, 24], 2 => [7, null, null, null]], [1, 2, 3]);
        $check->same(
            'Seul le Chevalier peut utiliser le Coup de bouclier.',
            $table->powerRefusal('shieldBash', 2, 2, 0),
            'Mage',
        );
        $check->same("Seul le Mage peut utiliser l'Échange téléporté.", $table->powerRefusal('swap', 0, 2, 0), 'Cheval');
        $check->same("Seul le Mage peut utiliser l'Échange téléporté.", $table->powerRefusal('swap', 3, 2, 0), 'Voleur');
        $check->same("Le personnage visé n'existe pas.", $table->powerRefusal('swap', 2, 4, 0), 'place vide');
        $check->same("Le personnage visé n'existe pas.", $table->powerRefusal('swap', 2, 2, 4), 'personnage 4');
        $check->same(
            'Un personnage ne peut pas se viser lui-même.',
            $table->powerRefusal('swap', 2, 1, 2),
            'le Mage lui-même',
        );
    },
    "Ce n'est pas son tour : 403 avant tout le reste" => function (Checker $check): void {
        $table = new Table([1 => [null, 20, null, null], 2 => [null, 7, null, null]]);
        $engine = new GameEngine(new SeededRandomness());
        $check->refused('NOT_YOUR_TURN', fn () => $engine->power($table->state, 20, Power::ShieldBash, 1, 10, 1));
    },
    'Distance : sens le plus court, en passant de la case 55 à la case 0' => function (Checker $check): void {
        // Chevalier en 0 (case 0) ; place 2 en 41 = case 55, juste derrière lui.
        $table = new Table([1 => [null, 0, null, null], 2 => [41, null, null, null]]);
        $check->same([[2, 0, 0, 38]], $table->targets('shieldBash'), 'derrière, à travers la case 0');

        // Chevalier en 54 (case 54) ; place 3 en 27 = case 55, juste devant lui.
        $table = new Table([1 => [null, 54, null, null], 3 => [27, null, null, null]]);
        $check->same([[3, 0, 54, 24]], $table->targets('shieldBash'), 'devant, case 55');

        // Places 3 et 4 seulement : la place 3 joue. Son Mage est en 26 (28 + 26 = case
        // 54) ; la place 4 en 16 (42 + 16 = case 2) : 4 cases devant, par 55 et 0.
        $table = new Table([3 => [null, null, 26, null], 4 => [16, null, null, null]], [3, 4]);
        $check->same([[4, 0, 30, 12]], $table->targets('swap'), 'échange en passant par la case 0');
        $table->power('swap', 2, 4, 0);
        $check->same([30, 12], [$table->pawns(3)[2], $table->pawns(4)[0]], 'positions');
        $players = $table->state->players;
        $check->same([[2], [0]], [$players[3]->pawnsOnSquare(2), $players[4]->pawnsOnSquare(54)], 'cases');
    },
];
