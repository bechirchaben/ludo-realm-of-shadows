<?php

// Relancer une partie finie : POST /api/games/{id}/rematch.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** La nouvelle partie d'une réponse, dans la forme de newGame(), avec un seul joueur. */
$asGame = fn (array $answer): array => [
    'id' => $answer['json']['game']['id'],
    'code' => $answer['json']['game']['code'],
    'tokens' => [$answer['json']['token']],
    'players' => [$answer['json']['playerId']],
];

return [
    'Le premier crée la nouvelle partie : même réponse que créer' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newFinishedGame(3);
        $before = $world->state($game, 1);
        $check->same(false, $before['rematch'], 'rematch avant');
        // Le joueur 1 (place 2, 2e du classement) le demande en premier.
        $answer = $world->rematch($game, 1);
        $check->same(200, $answer['status'], 'statut HTTP');
        $check->same(['token', 'playerId', 'game', 'events'], array_keys($answer['json']), 'champs');
        $new = $answer['json']['game'];
        $check->true($new['id'] !== $game['id'] && $new['code'] !== $game['code'], 'autre partie, autre code');
        $check->true($answer['json']['token'] !== $game['tokens'][1], 'autre jeton');
        $check->same(['waiting', 1, null], [$new['status'], $new['version'], $new['turn']], 'nouvelle partie');
        $playerId = $answer['json']['playerId'];
        $check->same([$playerId, $playerId, false], [$new['you'], $new['hostId'], $new['rematch']], 'hôte');
        $check->same(1, count($new['players']), 'personne n’y est mis sans l’avoir demandé');
        $player = $new['players'][0];
        $check->same([1, $before['players'][1]['name'], null, false], [
            $player['seat'], $player['name'], $player['rank'], $player['left'],
        ], 'joueur');
        $check->same([null, null, null, null], array_column($player['pawns'], 'progress'), 'personnages');
        $check->same([
            ['type' => 'joined', 'version' => 1, 'playerId' => $playerId],
        ], $answer['json']['events'], 'événements');

        // Les autres le voient dans l'ancienne partie, qui ne change pas autrement.
        $path = "/games/{$game['id']}/state?since={$before['version']}";
        $synced = $world->api->call('GET', $path, $game['tokens'][0])['json'];
        $version = $before['version'] + 1;
        $check->same([
            ['type' => 'rematch', 'version' => $version, 'playerId' => $game['players'][1]],
        ], $synced['events'], 'événement dans l’ancienne partie');
        $check->same([true, $version], [$synced['game']['rematch'], $synced['game']['version']], 'ancienne partie');
        $check->same($before['players'], $synced['game']['players'], 'classement gardé');
    },
    "Les suivants y entrent dans l'ordre, puis l'hôte lance" => function (
        HttpWorld $world,
        Checker $check,
    ) use ($asGame): void {
        $game = $world->newFinishedGame(4);
        $new = $asGame($world->rematch($game, 2));
        $version = $world->state($game)['version'];
        // Places données dans l'ordre 1, 3, 2, 4.
        foreach ([[3, [1, 3]], [0, [1, 2, 3]], [1, [1, 2, 3, 4]]] as [$player, $seats]) {
            $answer = $world->rematch($game, $player);
            $check->same(200, $answer['status'], 'statut HTTP');
            $check->same($new['id'], $answer['json']['game']['id'], 'même nouvelle partie');
            $check->same($new['players'][0], $answer['json']['game']['hostId'], 'hôte : le premier à demander');
            $check->same($seats, array_column($answer['json']['game']['players'], 'seat'), 'places');
            $check->same(['joined'], array_column($answer['json']['events'], 'type'), 'événements');
        }
        $check->same($version, $world->state($game)['version'], 'ancienne partie inchangée');
        $check->same(1, $world->countEvents($game['id'], 'rematch'), 'un seul événement');
        $check->same(204, $world->start($new)['status'], 'lancement');
        $state = $world->state($new);
        $check->same(['playing', $new['players'][0]], [$state['status'], $state['turn']['playerId']], 'en cours');
        $check->same('finished', $world->state($game)['status'], 'ancienne partie encore lisible');
    },
    '1 et 2 : jeton absent, inconnu ou joueur parti (401), autre partie (404)' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newFinishedGame(3);
        $other = $world->newGame(1);
        $ask = fn (string|int $id, ?string $token) => $world->track(
            $world->api->call('POST', "/games/$id/rematch", $token),
        );
        $world->expectError(401, 'UNAUTHENTICATED', $ask($game['id'], null));
        $world->expectError(401, 'UNAUTHENTICATED', $ask($game['id'], str_repeat('0', 64)));
        foreach ([$game['id'], 999_999_999, 'abc'] as $id) {
            $world->expectError(404, 'GAME_NOT_FOUND', $ask($id, $other['tokens'][0]));
        }
        $world->leave($game, 0);
        $world->expectError(401, 'UNAUTHENTICATED', $world->rematch($game, 0));
        $check->same(false, $world->state($game, 1)['rematch'], 'pas relancée');
        $check->same(200, $world->rematch($game, 1)['status'], 'un joueur encore là peut relancer');
        $world->expectError(405, 'METHOD_NOT_ALLOWED', $world->api->call('GET', "/games/{$game['id']}/rematch"), []);
    },
    '3 : partie en attente ou en cours (409)' => function (HttpWorld $world, Checker $check): void {
        foreach ([$world->newGame(2), $world->newStartedGame(2)] as $game) {
            $version = $world->state($game)['version'];
            $world->expectError(409, 'GAME_NOT_FINISHED', $world->rematch($game, 0));
            $check->same($version, $world->state($game)['version'], 'partie inchangée');
        }
    },
    '4 : nouvelle partie complète ou déjà lancée (409), même si le nom est pris' => function (
        HttpWorld $world,
    ) use ($asGame): void {
        $game = $world->newFinishedGame(3);
        $new = $asGame($world->rematch($game, 0));
        foreach (['Ami 1', 'Ami 2', 'Ami 3'] as $name) {
            $world->api->call('POST', '/games/join', null, ['code' => $new['code'], 'name' => $name]);
        }
        $world->expectError(409, 'GAME_FULL', $world->rematch($game, 1));
        $world->expectError(409, 'GAME_FULL', $world->rematch($game, 0));

        $game = $world->newFinishedGame(3);
        $new = $asGame($world->rematch($game, 0));
        $world->rematch($game, 1);
        $world->start($new);
        $world->expectError(409, 'GAME_FULL', $world->rematch($game, 2));
    },
    '5 : nom déjà dans la nouvelle partie (409)' => function (HttpWorld $world, Checker $check) use ($asGame): void {
        $game = $world->newFinishedGame(2);
        $names = array_column($world->state($game)['players'], 'name');
        $new = $asGame($world->rematch($game, 0));
        $world->expectError(409, 'NAME_TAKEN', $world->rematch($game, 0));
        // Quelqu'un d'autre est entré avec le code, au nom du second joueur.
        $world->api->call('POST', '/games/join', null, ['code' => $new['code'], 'name' => strtoupper($names[1])]);
        $world->expectError(409, 'NAME_TAKEN', $world->rematch($game, 1));
        $check->same(2, count($world->state($new)['players']), 'personne de plus');
        // Sorti de la nouvelle partie, le premier joueur peut y revenir.
        $world->leave($new, 0);
        $back = $world->rematch($game, 0);
        $check->same([200, $new['id']], [$back['status'], $back['json']['game']['id']], 'retour');
    },
    'Nouvelle partie supprimée : la demande suivante en crée une autre' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($asGame): void {
        $game = $world->newFinishedGame(2);
        $new = $asGame($world->rematch($game, 0));
        $before = $world->state($game);
        $check->same(204, $world->leave($new, 0)['status'], 'tout le monde est parti');
        $check->same(false, $world->exists($new['id']), 'nouvelle partie supprimée');
        // Le navigateur qui demande « quoi de neuf ? » doit apprendre ce changement.
        $path = "/games/{$game['id']}/state?since={$before['version']}";
        $synced = $world->api->call('GET', $path, $game['tokens'][1])['json'];
        $check->same([true, []], [$synced['changed'], $synced['events']], 'changement sans événement');
        $check->same(false, $synced['game']['rematch'], 'rematch redevient faux');

        $again = $world->rematch($game, 1);
        $check->same(200, $again['status'], 'nouvelle demande');
        $check->true($again['json']['game']['id'] !== $new['id'], 'encore une autre partie');
        $check->same($again['json']['playerId'], $again['json']['game']['hostId'], 'hôte');
        $check->same(2, $world->countEvents($game['id'], 'rematch'), 'un événement par partie créée');
    },
    'Une partie relancée peut être relancée à son tour' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($asGame): void {
        $first = $world->newFinishedGame(2);
        $second = $asGame($world->rematch($first, 0));
        $guest = $asGame($world->rematch($first, 1));
        $world->start($second);
        $world->leave($guest, 0);
        $check->same('finished', $world->state($second)['status'], 'deuxième partie finie');
        $third = $asGame($world->rematch($second, 0));
        $check->same(false, in_array($third['id'], [$first['id'], $second['id']], true), 'troisième partie');
        $world->expectError(409, 'GAME_FULL', $world->rematch($first, 0));
    },
    'Un corps reçu est ignoré, trop gros il est refusé' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newFinishedGame(4);
        $world->expectError(413, 'PAYLOAD_TOO_LARGE', $world->rematch($game, 0, str_repeat('x', 17 * 1024)));
        foreach (['', '{', '"texte"', ['name' => 'Autre', 'playerId' => 1]] as $player => $body) {
            $answer = $world->rematch($game, $player, $body);
            $check->same(200, $answer['status'], 'relance');
            $check->same(false, in_array('Autre', array_column($answer['json']['game']['players'], 'name'), true), 'nom');
        }
    },
];
