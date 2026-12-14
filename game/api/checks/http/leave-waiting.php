<?php

// Quitter la salle d'attente : POST /api/games/{id}/leave avant le lancement.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Rejoint la partie avec son code. */
$join = fn (HttpWorld $world, array $game, string $name): array => $world->api->call(
    'POST',
    '/games/join',
    null,
    ['code' => $game['code'], 'name' => $name],
);

return [
    'Réponse 204 sans corps, le joueur disparaît, les autres le voient' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newGame(3);
        $answer = $world->leave($game, 1);
        $check->same([204, []], [$answer['status'], $answer['json']], 'réponse');
        $check->same(0, preg_match('/^Content-Type:/mi', $answer['headers']), 'en-tête Content-Type');

        $synced = $world->api->call('GET', "/games/{$game['id']}/state?since=3", $game['tokens'][0])['json'];
        $check->same([['type' => 'left', 'version' => 4, 'playerId' => $game['players'][1]]], array_map(
            fn (array $event) => array_diff_key($event, ['name' => 0, 'rank' => 0]),
            $synced['events'],
        ), 'événement');
        // Places 1, 2, 3 : le joueur de la place 2 est arrivé le troisième.
        $check->same(['Joueur 3', null], [$synced['events'][0]['name'], $synced['events'][0]['rank']], 'nom et rang');
        $state = $synced['game'];
        $check->same(['waiting', 4], [$state['status'], $state['version']], 'statut et version');
        $check->same([1, 3], array_column($state['players'], 'seat'), 'places');
        $check->same([false, false], array_column($state['players'], 'left'), 'left toujours faux');
        $check->same($game['players'][0], $state['hostId'], 'hôte inchangé');

        $sql = "SELECT automatic FROM actions WHERE game_id = ? AND type = 'left'";
        $check->same(['automatic' => false], $world->db->fetchOne($sql, [$game['id']]), 'demandé par un joueur');
    },
    'Son jeton ne vaut plus rien, sur toutes les routes' => function (HttpWorld $world): void {
        $game = $world->newGame(2);
        $world->leave($game, 1);
        $world->expectError(401, 'UNAUTHENTICATED', $world->leave($game, 1));
        $world->expectError(401, 'UNAUTHENTICATED', $world->start($game, 1));
        $world->expectError(401, 'UNAUTHENTICATED', $world->rematch($game, 1));
        $world->expectError(401, 'UNAUTHENTICATED', $world->act($game, 1, ['type' => 'roll', 'version' => 3]));
        $state = $world->api->call('GET', "/games/{$game['id']}/state", $game['tokens'][1]);
        $world->expectError(401, 'UNAUTHENTICATED', $state);
    },
    'Sa place, son camp et son nom se libèrent' => function (HttpWorld $world, Checker $check) use ($join): void {
        $game = $world->newGame(4);
        $world->expectError(409, 'GAME_FULL', $join($world, $game, 'Nouveau'));
        // Place 3 : arrivé le deuxième.
        $world->leave($game, 2);
        $answer = $join($world, $game, 'JOUEUR 2');
        $check->same(200, $answer['status'], 'même nom accepté');
        $players = array_column($answer['json']['game']['players'], null, 'seat');
        $check->same(['JOUEUR 2', 'green'], [$players[3]['name'], $players[3]['camp']], 'place 3 redonnée');
        $check->same(['joined'], array_column($answer['json']['events'], 'type'), 'événements');
        $world->expectError(409, 'GAME_FULL', $join($world, $game, 'Nouveau'));
        // Plusieurs joueurs partis de la même partie, au même nom.
        $game['tokens'][2] = $answer['json']['token'];
        $check->same(204, $world->leave($game, 2)['status'], 'second départ');
        $check->same(200, $join($world, $game, 'Joueur 2')['status'], 'troisième joueur à ce nom');
        $check->same([1, 2, 3, 4], array_column($world->state($game)['players'], 'seat'), 'places');
    },
    "L'hôte part : le plus ancien arrivé le remplace et lance la partie" => function (
        HttpWorld $world,
        Checker $check,
    ) use ($join): void {
        $game = $world->newGame(3);
        $check->same(204, $world->leave($game, 0)['status'], "départ de l'hôte");
        // Arrivés dans l'ordre : places 1, 3, 2. Le nouvel hôte est donc à la place 3.
        $host = $game['players'][2];
        $check->same($host, $world->state($game, 1)['hostId'], 'nouvel hôte');
        $answer = $join($world, $game, 'Nouveau')['json'];
        $check->same([1, 2, 3], array_column($answer['game']['players'], 'seat'), 'place 1 redonnée');
        $check->same($host, $answer['game']['hostId'], "l'arrivant à la place 1 n'est pas hôte");

        $start = ['POST', "/games/{$game['id']}/start", $answer['token']];
        $world->expectError(403, 'NOT_HOST', $world->api->call(...$start));
        $world->expectError(403, 'NOT_HOST', $world->start($game, 1));
        $check->same(204, $world->start($game, 2)['status'], 'lancement par le nouvel hôte');
        $state = $world->state($game, 2);
        $check->same(['playing', $host], [$state['status'], $state['turn']['playerId']], "l'hôte joue en premier");
        $roll = $world->act($game, 2, ['type' => 'roll', 'version' => $state['version']]);
        $check->same(200, $roll['status'], 'premier lancer');
    },
    "Resté seul, l'hôte ne peut plus lancer" => function (HttpWorld $world): void {
        $game = $world->newGame(2);
        $world->leave($game, 0);
        $world->expectError(409, 'NOT_ENOUGH_PLAYERS', $world->start($game, 1));
    },
    'Le dernier qui part supprime la partie, et elle seule' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($join): void {
        $other = $world->newGame(1);
        $game = $world->newGame(2);
        $world->leave($game, 1);
        $check->true($world->exists($game['id']), 'encore là avec un joueur');
        $check->same(204, $world->leave($game, 0)['status'], 'dernier départ');
        $check->same(false, $world->exists($game['id']), 'partie supprimée');
        foreach (['players', 'actions'] as $table) {
            $row = $world->db->fetchOne("SELECT count(*) AS total FROM $table WHERE game_id = ?", [$game['id']]);
            $check->same(0, $row['total'], "lignes restantes dans $table");
        }
        $check->true($world->exists($other['id']), 'autre partie gardée');
        $world->expectError(401, 'UNAUTHENTICATED', $world->leave($game, 0));
        $world->expectError(404, 'GAME_NOT_FOUND', $join($world, $game, 'Tard'));
    },
    'Jeton absent ou inconnu (401), autre partie ou inconnue (404)' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newGame(2);
        $other = $world->newGame(2);
        $leave = fn (string|int $id, ?string $token) => $world->api->call('POST', "/games/$id/leave", $token);

        $world->expectError(401, 'UNAUTHENTICATED', $leave($game['id'], null));
        $world->expectError(401, 'UNAUTHENTICATED', $leave($game['id'], str_repeat('0', 64)));
        $world->expectError(401, 'UNAUTHENTICATED', $leave(999_999_999, null));
        foreach ([$game['id'], 999_999_999, 'abc', '0', '1%27'] as $id) {
            $world->expectError(404, 'GAME_NOT_FOUND', $leave($id, $other['tokens'][0]));
        }
        foreach ([$game, $other] as $untouched) {
            $check->same(2, $world->state($untouched)['version'], 'partie inchangée');
        }
        $world->expectError(405, 'METHOD_NOT_ALLOWED', $world->api->call('GET', "/games/{$game['id']}/leave"), []);
    },
    'Un corps reçu est ignoré, trop gros il est refusé' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(4);
        $world->expectError(413, 'PAYLOAD_TOO_LARGE', $world->leave($game, 3, str_repeat('x', 17 * 1024)));
        foreach (['', '{', '"texte"', ['playerId' => $game['players'][0]]] as $index => $body) {
            $check->same(204, $world->leave($game, 3 - $index, $body)['status'], 'départ');
        }
    },
];
