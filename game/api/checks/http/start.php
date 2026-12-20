<?php

// Lancer une partie : POST /api/games/{id}/start.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

return [
    "L'hôte lance à 2, 3 ou 4 joueurs : 204 sans corps, puis état à jour" => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        foreach ([2 => [1, 3], 3 => [1, 2, 3], 4 => [1, 2, 3, 4]] as $playerCount => $seats) {
            $game = $world->newGame($playerCount);
            $answer = $world->start($game);
            $check->same([204, []], [$answer['status'], $answer['json']], 'réponse');

            $path = "/games/{$game['id']}/state?since=$playerCount";
            $synced = $world->api->call('GET', $path, $game['tokens'][1])['json'];
            $state = $synced['game'];
            $version = $playerCount + 1;
            $check->same(['playing', $version], [$state['status'], $state['version']], 'statut et version');
            $check->same($seats, array_column($state['players'], 'seat'), 'places');
            $check->same($game['players'][0], $state['hostId'], 'hôte');
            // 2 cartes pour chacun, puis 1 pour l'hôte qui commence. Le joueur qui lit
            // (le joueur 1) ne voit que les noms de ses propres cartes.
            $drawn = [];
            foreach ($game['players'] as $index => $playerId) {
                $drawn[] = ['cardDrawn', $playerId, 2, 'start', $index === 1];
            }
            $drawn[] = ['cardDrawn', $game['players'][0], 1, 'turn', false];
            $check->same(
                [['type' => 'started', 'version' => $version, 'playerId' => $game['players'][0]]],
                array_slice($synced['events'], 0, 1),
                'lancement',
            );
            $check->same($drawn, array_map(
                fn (array $e) => [$e['type'], $e['playerId'], $e['count'], $e['reason'], $e['cards'] !== null],
                array_slice($synced['events'], 1),
            ), 'cartes distribuées');
            $check->same(['remaining' => 15 - 2 * $playerCount - 1, 'discarded' => 0], $state['deck'], 'paquet');

            $remaining = $state['turn']['remainingMs'];
            $check->true($remaining > 55_000 && $remaining <= 60_000, "temps restant ($remaining)");
            unset($state['turn']['remainingMs']);
            $check->same([
                'playerId' => $game['players'][0], 'step' => 'roll', 'face' => null, 'sixesInARow' => 0,
                'moves' => [], 'powerUsed' => false, 'powers' => [], 'cardPlayed' => false, 'cards' => [],
                'loadedFace' => null, 'bonus' => false, 'sprintPending' => false, 'stealChoice' => null,
                'durationMs' => 60_000,
            ], $state['turn'], 'tour (vu par un joueur qui attend : aucune carte jouable)');
        }
    },
    "La réponse 204 n'annonce aucun type de contenu" => function (HttpWorld $world, Checker $check): void {
        $headers = $world->start($world->newGame(2))['headers'];
        $check->same(0, preg_match('/^Content-Type:/mi', $headers), 'en-tête Content-Type');
    },
    'Le lancement est enregistré comme une demande de joueur' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(2);
        $row = $world->db->fetchOne(
            "SELECT player_id, version, automatic FROM actions WHERE game_id = ? AND type = 'started'",
            [$game['id']],
        );
        $check->same(['player_id' => $game['players'][0], 'version' => 3, 'automatic' => false], $row, 'ligne');
    },
    'Un corps reçu est ignoré' => function (HttpWorld $world, Checker $check): void {
        foreach (['', '{', '"texte"', ['playerId' => 1, 'version' => 99]] as $body) {
            $check->same(204, $world->start($world->newGame(2), 0, $body)['status'], 'lancement');
        }
    },
    'Jeton absent ou inconnu (401), autre partie ou inconnue (404)' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newGame(2);
        $other = $world->newGame(2);
        $start = fn (string|int $id, ?string $token) => $world->api->call('POST', "/games/$id/start", $token);

        $world->expectError(401, 'UNAUTHENTICATED', $start($game['id'], null));
        $world->expectError(401, 'UNAUTHENTICATED', $start($game['id'], str_repeat('0', 64)));
        $world->expectError(401, 'UNAUTHENTICATED', $start(999_999_999, null));
        foreach ([$game['id'], 999_999_999, 'abc', '0', '1%27'] as $id) {
            $world->expectError(404, 'GAME_NOT_FOUND', $start($id, $other['tokens'][0]));
        }
        foreach ([$game, $other] as $untouched) {
            $state = $world->state($untouched);
            $check->same(['waiting', 2], [$state['status'], $state['version']], 'partie inchangée');
        }
        $world->expectError(405, 'METHOD_NOT_ALLOWED', $world->api->call('GET', "/games/{$game['id']}/start"), []);
    },
    "Un autre joueur que l'hôte est refusé (403), avant et après le départ" => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newGame(4);
        foreach ([1, 2, 3] as $player) {
            $world->expectError(403, 'NOT_HOST', $world->start($game, $player));
        }
        $state = $world->state($game);
        $check->same(['waiting', 4], [$state['status'], $state['version']], 'partie inchangée');
        $check->same(204, $world->start($game)['status'], 'lancement');
        $world->expectError(403, 'NOT_HOST', $world->start($game, 1));
    },
    'Seul (409), puis deux fois (409)' => function (HttpWorld $world, Checker $check): void {
        $alone = $world->newGame(1);
        $world->expectError(409, 'NOT_ENOUGH_PLAYERS', $world->start($alone));
        $state = $world->state($alone);
        $check->same(['waiting', 1, null], [$state['status'], $state['version'], $state['turn']], 'partie inchangée');

        $game = $world->newStartedGame(2);
        $world->setDeadline($game['id'], 30_000);
        $world->expectError(409, 'GAME_ALREADY_STARTED', $world->start($game));
        $state = $world->state($game);
        $check->same(3, $state['version'], 'version inchangée');
        $check->true($state['turn']['remainingMs'] <= 30_000, 'minuteur inchangé');
        $check->same(1, $world->countEvents($game['id'], 'started'), 'un seul départ');
    },
    'Arrivée après le lancement refusée, même avec des places libres' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newStartedGame(2);
        foreach (['Tard', 'Joueur 1'] as $name) {
            $join = $world->api->call('POST', '/games/join', null, ['code' => $game['code'], 'name' => $name]);
            $world->expectError(409, 'GAME_FULL', $join);
            $check->same(false, str_contains($join['json']['error']['message'], '4 joueurs'), 'message exact');
        }
        $state = $world->state($game);
        $check->same([2, 3], [count($state['players']), $state['version']], 'joueurs et version');
    },
    'À 2 : le temps écoulé passe la main de la place 1 à la place 3, puis revient' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newStartedGame(2);
        foreach ([1, 0, 1] as $player) {
            $world->setDeadline($game['id'], -1);
            $check->same($game['players'][$player], $world->state($game)['turn']['playerId'], 'joueur actif');
        }
    },
];
