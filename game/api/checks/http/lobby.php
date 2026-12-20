<?php

// Créer et rejoindre une partie ; adresses inconnues.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

return [
    'Créer une partie : forme de la réponse' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(1);
        $state = $world->state($game);
        $check->same(
            ['id', 'code', 'status', 'version', 'you', 'hostId', 'rematch', 'players', 'turn', 'lastRoll', 'clock', 'hand', 'traps', 'deck'],
            array_keys($state),
            'champs de « game »',
        );
        $check->same(1, preg_match('/^[A-HJ-NP-Z2-9]{6}$/', $state['code']), 'code de partie');
        $check->same([$game['players'][0], $game['players'][0]], [$state['you'], $state['hostId']], 'créateur = hôte');
        $check->same(['waiting', null, null, null], [$state['status'], $state['turn'], $state['lastRoll'], $state['clock']], 'état');
        $check->same([[], [], null], [$state['hand'], $state['traps'], $state['deck']], 'pas encore de cartes ni de pièges');
        $check->same(false, $state['rematch'], 'pas encore relancée');
        $check->same([
            'id' => $game['players'][0], 'seat' => 1, 'camp' => 'red', 'name' => 'Joueur 1', 'rank' => null,
            'left' => false, 'handCount' => 0, 'cursed' => false, 'skipNext' => false,
            'pawns' => [
                ['pawn' => 0, 'character' => 'horse', 'progress' => null, 'shielded' => false, 'hidden' => false, 'cooldown' => 0],
                ['pawn' => 1, 'character' => 'knight', 'progress' => null, 'shielded' => false, 'hidden' => false, 'cooldown' => 0],
                ['pawn' => 2, 'character' => 'mage', 'progress' => null, 'shielded' => false, 'hidden' => false, 'cooldown' => 0],
                ['pawn' => 3, 'character' => 'thief', 'progress' => null, 'shielded' => false, 'hidden' => false, 'cooldown' => 0],
            ],
        ], $state['players'][0], 'joueur');
    },
    "Le jeton fait 64 caractères, la base n'a que son empreinte" => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(1);
        $token = $game['tokens'][0];
        $check->same(1, preg_match('/^[0-9a-f]{64}$/', $token), 'jeton');
        $row = $world->db->fetchOne('SELECT * FROM players WHERE id = ?', [$game['players'][0]]);
        $check->same(hash('sha256', $token), $row['token_hash'], 'empreinte');
        $check->same(false, in_array($token, $row, true), 'jeton présent en base');
    },
    "Places données dans l'ordre 1, 3, 2, 4" => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(1);
        foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $number => $seats) {
            $body = ['code' => $game['code'], 'name' => "Invité $number"];
            $answer = $world->api->call('POST', '/games/join', null, $body)['json'];
            $check->same($seats, array_column($answer['game']['players'], 'seat'), 'places occupées');
            $check->same($game['players'][0], $answer['game']['hostId'], 'hôte');
            $check->same($answer['playerId'], $answer['game']['you'], 'you');
        }
    },
    'Pas de départ automatique à 4 joueurs, le 5e est refusé' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(3);
        $check->same('waiting', $world->state($game)['status'], 'statut à 3 joueurs');
        // Le code est aussi accepté en minuscules.
        $body = ['code' => strtolower($game['code']), 'name' => 'Dernier'];
        $last = $world->api->call('POST', '/games/join', null, $body);
        $check->same(200, $last['status'], 'arrivée du 4e');
        $state = $last['json']['game'];
        $check->same(['waiting', 4, null], [$state['status'], $state['version'], $state['turn']], 'toujours en attente');
        $check->same(['red', 'blue', 'green', 'pink'], array_column($state['players'], 'camp'), 'camps');
        $check->same([1, 2, 3, 4], array_column($state['players'], 'seat'), 'places');
        $check->same(['joined'], array_column($last['json']['events'], 'type'), 'événements');

        $fifth = $world->api->call('POST', '/games/join', null, ['code' => $game['code'], 'name' => 'Cinquième']);
        $world->expectError(409, 'GAME_FULL', $fifth);
        $state = $world->state($game);
        $check->same(['waiting', 4], [$state['status'], $state['version']], 'inchangée après le refus');
    },
    'Code inconnu, nom déjà pris' => function (HttpWorld $world): void {
        $join = fn (string $code, string $name) => $world->api->call(
            'POST',
            '/games/join',
            null,
            ['code' => $code, 'name' => $name],
        );
        $game = $world->newGame(1);
        // Ce code existe si peu de fois (1 sur un milliard) que l'essai est sûr.
        $world->expectError(404, 'GAME_NOT_FOUND', $join('ZZZZZZ', 'Bob'));
        $world->expectError(409, 'NAME_TAKEN', $join($game['code'], ' JOUEUR 1 '));
        $join($game['code'], 'Éloïse');
        $world->expectError(409, 'NAME_TAKEN', $join($game['code'], 'éLOÏSE'));
    },
    'Données invalides refusées' => function (HttpWorld $world): void {
        $create = fn (array|string|null $body) => $world->api->call('POST', '/games', null, $body);
        foreach ([null, '', '{"name":', '"Bob"', '[]', ['name' => 'B'], ['name' => 12]] as $body) {
            $world->expectError(422, 'INVALID_REQUEST', $create($body), ['fields' => ['name']]);
        }
        $world->expectError(422, 'INVALID_REQUEST', $create(['name' => 'Bob', 'x' => 1]), ['fields' => ['x']]);
        $join = $world->api->call('POST', '/games/join', null, ['code' => 'ABC', 'name' => 'Bob']);
        $world->expectError(422, 'INVALID_REQUEST', $join, ['fields' => ['code']]);
    },
    'Un nom avec du HTML ou du SQL reste un simple texte' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newGame(1);
        $name = "<b>'; --\"é€";
        $answer = $world->api->call('POST', '/games/join', null, ['code' => $game['code'], 'name' => $name]);
        $check->same($name, $answer['json']['game']['players'][1]['name'], 'nom');
    },
    'Adresse inconnue, mauvaise méthode, pas de cache' => function (HttpWorld $world, Checker $check): void {
        $world->expectError(404, 'NOT_FOUND', $world->api->call('GET', '/nowhere'), []);
        $world->expectError(404, 'NOT_FOUND', $world->api->call('GET', '/games//state'), []);
        $world->expectError(405, 'METHOD_NOT_ALLOWED', $world->api->call('DELETE', '/games'), []);
        $world->expectError(405, 'METHOD_NOT_ALLOWED', $world->api->call('GET', '/games/1/actions'), []);
        $headers = $world->api->call('GET', '/nowhere')['headers'];
        $check->true(str_contains($headers, 'Cache-Control: no-store'), 'Cache-Control');
        $check->true(str_contains($headers, 'Content-Type: application/json'), 'Content-Type');
    },
];
