<?php

// Synchronisation : GET /api/games/{id}/state, et minuteur.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

return [
    'Sans jeton : 401 ; partie des autres ou inconnue : 404' => function (HttpWorld $world): void {
        $game = $world->newGame(1);
        $other = $world->newGame(1);
        $get = fn (string|int $id, ?string $token) => $world->api->call('GET', "/games/$id/state", $token);
        $token = $game['tokens'][0];

        $world->expectError(401, 'UNAUTHENTICATED', $get($game['id'], null));
        $world->expectError(401, 'UNAUTHENTICATED', $get($game['id'], str_repeat('0', 64)));
        $world->expectError(401, 'UNAUTHENTICATED', $get($game['id'], 'x'));
        $world->expectError(401, 'UNAUTHENTICATED', $get(999_999_999, null));
        foreach ([$other['id'], 999_999_999, 'abc', '0', '-1', '1%27', str_repeat('9', 40)] as $id) {
            $world->expectError(404, 'GAME_NOT_FOUND', $get($id, $token));
        }
    },
    'Avec ou sans « since »' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(2);
        $get = fn (string $query) => $world->api->call('GET', "/games/{$game['id']}/state$query", $game['tokens'][1]);

        $check->same(['changed' => false, 'version' => 2], $get('?since=2')['json'], 'rien de neuf');

        $full = $get('')['json'];
        $check->same([true, []], [$full['changed'], $full['events']], 'sans since : état, sans événement');
        $check->same($game['players'][1], $full['game']['you'], 'you');

        $all = $get('?since=0')['json']['events'];
        $check->same([
            ['type' => 'joined', 'version' => 1, 'playerId' => $game['players'][0]],
            ['type' => 'joined', 'version' => 2, 'playerId' => $game['players'][1]],
        ], $all, 'since=0 : tout');
        $check->same([$all[1]], $get('?since=1')['json']['events'], 'since=1');

        $future = $get('?since=999999999999')['json'];
        $check->same([true, []], [$future['changed'], $future['events']], 'version inconnue : état complet');

        foreach (['abc', '-1', '1.5', '', '%201', '1%0A', str_repeat('9', 30)] as $since) {
            $world->expectError(422, 'INVALID_REQUEST', $get("?since=$since"), ['fields' => ['since']]);
        }
    },
    'Temps écoulé : 4 navigateurs en même temps, la main passe une seule fois' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newStartedGame(4);
        $world->setDeadline($game['id'], -5_000);
        $answers = $world->race($game, array_map(
            fn (string $token) => ['GET', "/games/{$game['id']}/state?since=5", $token],
            $game['tokens'],
        ));

        foreach ($answers as $reader => $answer) {
            $check->same(200, $answer['status'], 'statut HTTP');
            $check->same(6, $answer['json']['game']['version'], 'version');
            $check->same($game['players'][1], $answer['json']['game']['turn']['playerId'], 'joueur actif');
            $check->true($answer['json']['game']['turn']['remainingMs'] > 55_000, 'nouveau tour de 60 s');
            // Le joueur suivant pioche : seul lui voit le nom de sa carte.
            $drawn = $answer['json']['events'][1] ?? [];
            $check->same([
                ['type' => 'timedOut', 'version' => 6, 'playerId' => $game['players'][0]],
            ], array_slice($answer['json']['events'], 0, 1), 'événements');
            $check->same(
                [2, 'cardDrawn', $game['players'][1], 'turn', $reader === 1],
                [count($answer['json']['events']), $drawn['type'] ?? null, $drawn['playerId'] ?? null, $drawn['reason'] ?? null, ($drawn['cards'] ?? null) !== null],
                'pioche du joueur suivant',
            );
        }

        $check->same(1, $world->countEvents($game['id'], 'timedOut'), 'lignes dans l’historique');
    },
    'Temps écoulé pendant le choix du personnage : pas de coup automatique' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newStartedGame(4);
        $world->setPawns($game['players'][0], [10, 60, 60, 60]);
        $world->act($game, 0, ['type' => 'roll', 'version' => 5]);
        $world->setDeadline($game['id'], -1);
        $state = $world->state($game);
        $check->same(10, $state['players'][0]['pawns'][0]['progress'], 'personnage inchangé');
        $check->same([$game['players'][1], 'roll', null], [
            $state['turn']['playerId'],
            $state['turn']['step'],
            $state['turn']['face'],
        ], 'tour suivant');
    },
    'Le temps restant vient du serveur' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(4);
        $world->setDeadline($game['id'], 12_000);
        $remaining = $world->state($game)['turn']['remainingMs'];
        $check->true($remaining > 10_000 && $remaining <= 12_000, "temps restant ($remaining)");
    },
];
