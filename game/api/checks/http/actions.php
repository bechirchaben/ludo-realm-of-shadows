<?php

// Actions refusées : chaque erreur du contrat, et leur ordre.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

return [
    '1 et 2 : jeton (401), puis partie (404), avant tout le reste' => function (HttpWorld $world): void {
        $game = $world->newGame(1);
        $world->expectError(401, 'UNAUTHENTICATED', $world->api->call('POST', '/games/999999999/actions', null, '{'));
        $call = $world->api->call('POST', '/games/999999999/actions', $game['tokens'][0], '{');
        $world->expectError(404, 'GAME_NOT_FOUND', $call);
    },
    '3 : partie pas en cours (409), même avec un corps invalide' => function (HttpWorld $world): void {
        $game = $world->newGame(3);
        $world->expectError(409, 'GAME_NOT_PLAYING', $world->act($game, 0, '{'));
        $world->expectError(409, 'GAME_NOT_PLAYING', $world->act($game, 0, ['type' => 'roll', 'version' => 3]));
    },
    "4 : action invalide (422), même si ce n'est pas son tour" => function (HttpWorld $world): void {
        $game = $world->newStartedGame(4);
        $cases = [
            [null, ['type']],
            ['{"type":"roll"', ['type']],
            [['type' => 'cheat', 'version' => 5], ['type']],
            [['type' => 'roll', 'version' => '5'], ['version']],
            ['{"type":"roll","version":5.5}', ['version']],
            [['type' => 'roll', 'version' => 5, 'face' => 6], ['face']],
            [['type' => 'move', 'version' => 5, 'pawn' => 4], ['pawn']],
            [['type' => 'move', 'version' => 5, 'pawn' => 0, 'playerId' => $game['players'][0]], ['playerId']],
        ];
        foreach ($cases as [$body, $fields]) {
            foreach ([0, 1] as $player) {
                $answer = $world->act($game, $player, $body);
                $world->expectError(422, 'INVALID_ACTION', $answer, ['fields' => $fields]);
            }
        }
    },
    '5 : pas son tour (403), même avec une version périmée' => function (HttpWorld $world): void {
        $game = $world->newStartedGame(4);
        foreach ([1, 2, 3] as $player) {
            $world->expectError(403, 'NOT_YOUR_TURN', $world->act($game, $player, ['type' => 'roll', 'version' => 1]));
        }
    },
    '6 : version périmée (409), même à la mauvaise étape' => function (HttpWorld $world): void {
        $game = $world->newStartedGame(4);
        foreach ([4, 6, 99_999_999_999] as $version) {
            $answer = $world->act($game, 0, ['type' => 'move', 'version' => $version, 'pawn' => 0]);
            $world->expectError(409, 'STALE_VERSION', $answer, ['currentVersion' => 5]);
        }
    },
    '7 et 8 : mauvaise étape, déplacement illégal (422)' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(4);
        // Ainsi, n'importe quelle face permet de jouer le personnage 2, et lui seul.
        $world->setPawns($game['players'][0], [60, 60, 10, 60]);
        $move = fn (int $version, int $pawn) => $world->act($game, 0, [
            'type' => 'move',
            'version' => $version,
            'pawn' => $pawn,
        ]);

        $world->expectError(422, 'WRONG_STEP', $move(5, 2));
        $rolled = $world->act($game, 0, ['type' => 'roll', 'version' => 5]);
        $check->same(200, $rolled['status'], 'lancer');
        $face = $rolled['json']['game']['turn']['face'];
        $check->same([
            ['pawn' => 2, 'to' => 10 + $face, 'bounced' => false, 'trot' => false, 'shadow' => false, 'jump' => false, 'captured' => []],
        ], $rolled['json']['game']['turn']['moves'], 'déplacements permis');
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, ['type' => 'roll', 'version' => 6]));
        $world->expectError(422, 'ILLEGAL_MOVE', $move(6, 1));

        $moved = $move(6, 2);
        $check->same(200, $moved['status'], 'déplacement');
        // Sans 6, la main passe : le joueur suivant pioche aussitôt.
        $types = $face === 6 ? ['moved'] : ['moved', 'cardDrawn'];
        $check->same($types, array_column($moved['json']['events'], 'type'), 'événements');
        $event = $moved['json']['events'][0];
        // L'ordre des champs n'a pas de sens en JSON : on les trie pour comparer.
        ksort($event);
        $check->same([
            'arrived' => false, 'bounced' => false, 'captured' => [], 'extraRoll' => $face === 6, 'from' => 10,
            'jump' => false,
            'pawn' => 2, 'playerId' => $game['players'][0], 'resisted' => [], 'shadow' => false, 'to' => 10 + $face,
            'trot' => false,
            'type' => 'moved', 'version' => 7,
        ], $event, 'événement');
    },
    'Une action en retard est refusée et la main passe' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(4);
        $world->setDeadline($game['id'], -1);
        $world->expectError(403, 'NOT_YOUR_TURN', $world->act($game, 0, ['type' => 'roll', 'version' => 5]));
        $state = $world->state($game);
        $check->same([6, $game['players'][1]], [$state['version'], $state['turn']['playerId']], 'version et tour');
        $check->same(0, $world->countEvents($game['id'], 'rolled'), 'aucun lancer enregistré');
    },
];
