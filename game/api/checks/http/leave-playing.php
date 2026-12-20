<?php

// Quitter une partie en cours ou finie. Tous les cas du classement sont dans
// cases/departures.php ; ici, ce que la base garde et ce que l'API renvoie.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Joueur de la vue, par son numéro dans l'ordre des places. */
$pawnsOf = fn (array $state, int $player): array => array_column($state['players'][$player]['pawns'], 'progress');

return [
    'À 2 : celui qui reste gagne, pendant son tour ou non' => function (HttpWorld $world, Checker $check) use (
        $pawnsOf,
    ): void {
        foreach ([0 => 1, 1 => 0] as $leaver => $winner) {
            $game = $world->newStartedGame(2);
            $world->setPawns($game['players'][$leaver], [10, 60, null, 57]);
            $world->setPawns($game['players'][$winner], [5, 60, null, 57]);
            $check->same(204, $world->leave($game, $leaver)['status'], 'départ');

            $path = "/games/{$game['id']}/state?since=3";
            $synced = $world->api->call('GET', $path, $game['tokens'][$winner])['json'];
            $state = $synced['game'];
            $check->same(['finished', 4, null], [$state['status'], $state['version'], $state['turn']], 'fin');
            $check->same([$leaver => true, $winner => false], [
                $leaver => $state['players'][$leaver]['left'],
                $winner => $state['players'][$winner]['left'],
            ], 'left');
            $check->same([2, 1], [
                $state['players'][$leaver]['rank'],
                $state['players'][$winner]['rank'],
            ], 'classement');
            $check->same([null, null, null, null], $pawnsOf($state, $leaver), 'personnages du joueur parti');
            $check->same([5, 60, null, 57], $pawnsOf($state, $winner), 'personnages du vainqueur');
            $check->same(['left', 'gameOver'], array_column($synced['events'], 'type'), 'événements');
            $check->same(2, $synced['events'][0]['rank'], 'rang annoncé');
            $check->same($game['players'][$winner], $synced['events'][1]['playerId'], 'vainqueur annoncé');
            $world->expectError(401, 'UNAUTHENTICATED', $world->leave($game, $leaver));
        }
    },
    'À 3 et 4, pendant son tour : la main passe avec un minuteur neuf' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($pawnsOf): void {
        foreach ([3 => null, 4 => 6] as $playerCount => $face) {
            $game = $world->newStartedGame($playerCount);
            $world->setPawns($game['players'][0], [10, null, null, null]);
            $world->setDeadline($game['id'], 5_000);
            if ($face !== null) {
                // Il doit choisir un personnage : étape « move ».
                $world->setFaceToPlay($game['id'], $face);
            }
            $check->same(204, $world->leave($game, 0)['status'], 'départ');
            $state = $world->state($game, 1);
            $check->same([
                'playerId' => $game['players'][1], 'step' => 'roll', 'face' => null, 'sixesInARow' => 0,
                'moves' => [], 'powerUsed' => false, 'powers' => [], 'cardPlayed' => false,
                'loadedFace' => null, 'bonus' => false, 'sprintPending' => false, 'stealChoice' => null,
                'durationMs' => 60_000,
            ], array_diff_key($state['turn'], ['remainingMs' => 0, 'cards' => []]), 'tour');
            $check->true($state['turn']['remainingMs'] > 55_000, 'minuteur neuf');
            $left = $state['players'][0];
            $check->same([true, $playerCount, 'Joueur 1'], [$left['left'], $left['rank'], $left['name']], 'joueur parti');
            $check->same([null, null, null, null], $pawnsOf($state, 0), 'personnages');
            $check->same($playerCount, count($state['players']), 'il reste affiché');
            $roll = $world->act($game, 1, ['type' => 'roll', 'version' => $state['version']]);
            $check->same(200, $roll['status'], 'lancer du suivant');
        }
    },
    'Hors de son tour : le tour en cours et son minuteur continuent' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newStartedGame(3);
        $world->setPawns($game['players'][0], [10, 60, 60, 60]);
        $world->act($game, 0, ['type' => 'roll', 'version' => 4]);
        $world->setDeadline($game['id'], 30_000);
        $before = $world->state($game)['turn'];
        $check->same(204, $world->leave($game, 1)['status'], 'départ');
        $after = $world->state($game)['turn'];
        $check->true($after['remainingMs'] <= $before['remainingMs'], 'minuteur non relancé');
        unset($before['remainingMs'], $after['remainingMs']);
        $check->same($before, $after, 'tour');
        $move = fn (int $version) => $world->act($game, 0, ['type' => 'move', 'version' => $version, 'pawn' => 0]);
        $world->expectError(409, 'STALE_VERSION', $move(5), ['currentVersion' => 6]);
        $check->same(200, $move(6)['status'], 'déplacement');
        $world->setDeadline($game['id'], -1);
        $next = $world->state($game)['turn']['playerId'];
        $check->true($next !== $game['players'][1], 'le joueur parti ne joue plus');
    },
    "Un joueur classé part : rien d'autre ne change" => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(3);
        $world->finishNow($game, 0);
        $before = $world->state($game, 1);
        $check->same(204, $world->leave($game, 0)['status'], 'départ');
        $after = $world->state($game, 1);
        $check->same($before['version'] + 1, $after['version'], 'version');
        // Ses cartes vont à la défausse.
        $check->same($before['deck']['discarded'] + $before['players'][0]['handCount'], $after['deck']['discarded'], 'défausse');
        $before['players'][0]['left'] = true;
        $before['players'][0]['handCount'] = 0;
        $check->same($before['players'], $after['players'], 'joueurs');
        unset($before['turn']['remainingMs'], $after['turn']['remainingMs']);
        $check->same($before['turn'], $after['turn'], 'tour');
        // L'autre part aussi : la place 3 pour lui, la 2 pour le dernier.
        $world->leave($game, 1);
        $state = $world->state($game, 2);
        $check->same(['finished', [1, 3, 2]], [$state['status'], array_column($state['players'], 'rank')], 'fin');
    },
    'À 4, trois départs de suite : 4e, 3e, 2e' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(4);
        foreach ([2, 0, 3] as $player) {
            $check->same(204, $world->leave($game, $player)['status'], 'départ');
        }
        $state = $world->state($game, 1);
        $check->same('finished', $state['status'], 'statut');
        $check->same([3, 1, 4, 2], array_column($state['players'], 'rank'), 'classement');
        $check->same([true, false, true, true], array_column($state['players'], 'left'), 'left');
        $check->same(1, $world->countEvents($game['id'], 'gameOver'), 'une seule fin');
    },
    'Partie finie : seul « left » change, la partie reste' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newFinishedGame(2);
        $before = $world->state($game, 1);
        $check->same(204, $world->leave($game, 0)['status'], 'départ');
        $synced = $world->api->call(
            'GET',
            "/games/{$game['id']}/state?since={$before['version']}",
            $game['tokens'][1],
        )['json'];
        $check->same(['left'], array_column($synced['events'], 'type'), 'événements');
        $check->same(1, $synced['events'][0]['rank'], 'rang annoncé');
        // Partie finie : le paquet n'est plus montré ; la main du partant va à la défausse.
        $check->same([null, null], [$before['deck'], $synced['game']['deck']], 'paquet caché');
        $before['players'][0]['left'] = true;
        $before['players'][0]['handCount'] = 0;
        $check->same($before['players'], $synced['game']['players'], 'joueurs');
        $check->same('finished', $synced['game']['status'], 'statut');
        $check->same(204, $world->leave($game, 1)['status'], 'dernier départ');
        $check->true($world->exists($game['id']), "une partie finie n'est pas supprimée");
    },
];
