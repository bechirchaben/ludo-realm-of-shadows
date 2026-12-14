<?php

// Relances exactement en même temps, entre elles ou avec un départ.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** « ok », ou le code d'erreur de la réponse. */
$result = fn (array $answer) => $answer['json']['error']['code'] ?? 'ok';

$rematch = fn (array $game, int $player): array => ['POST', "/games/{$game['id']}/rematch", $game['tokens'][$player]];

return [
    '4 relances simultanées : une seule nouvelle partie, avec les 4 joueurs' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($result, $rematch): void {
        for ($round = 0; $round < 3; $round++) {
            $game = $world->newFinishedGame(4);
            $requests = array_map(fn (int $player) => $rematch($game, $player), [0, 1, 2, 3]);
            $answers = array_map($world->track(...), $world->race($game, $requests));
            $check->same(['ok', 'ok', 'ok', 'ok'], array_map($result, $answers), 'réponses');
            $games = array_map(fn (array $answer) => $answer['json']['game']['id'], $answers);
            $check->same(1, count(array_unique($games)), 'nouvelles parties');
            $seats = $world->db->fetchAll('SELECT seat FROM players WHERE game_id = ? ORDER BY seat', [$games[0]]);
            $check->same([1, 2, 3, 4], array_column($seats, 'seat'), 'places');
            $check->same(1, $world->countEvents($game['id'], 'rematch'), 'un seul événement');
        }
    },
    'Double clic sur « Relancer » : une entrée, un nom déjà pris' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($result, $rematch): void {
        $game = $world->newFinishedGame(2);
        $answers = array_map($world->track(...), $world->race($game, [$rematch($game, 0), $rematch($game, 0)]));
        $results = array_map($result, $answers);
        sort($results);
        $check->same(['NAME_TAKEN', 'ok'], $results, 'réponses');
    },
    'Relance pendant que la nouvelle partie se vide : jamais de blocage' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($result, $rematch): void {
        $seen = ['entré dans la même' => 0, 'en a créé une autre' => 0];
        for ($round = 0; $round < 8; $round++) {
            $game = $world->newFinishedGame(2);
            $first = $world->rematch($game, 0)['json'];
            $newId = $first['game']['id'];
            $requests = [['POST', "/games/$newId/leave", $first['token']], $rematch($game, 1)];
            // On retient l'ancienne partie, puis la nouvelle : deux attentes différentes.
            $held = $round < 4 ? $game : ['id' => $newId];
            $ordered = $round % 2 === 0 ? $requests : array_reverse($requests);
            $answers = array_map($world->track(...), $world->race($held, $ordered));
            $check->same(['ok', 'ok'], array_map($result, $answers), 'réponses');

            $joined = $answers[$round % 2 === 0 ? 1 : 0]['json'];
            $check->true($world->exists($joined['game']['id']), 'la partie reçue existe');
            $isSame = $joined['game']['id'] === $newId;
            $check->same($isSame, $world->exists($newId), 'première relance gardée seulement si on y entre');
            $path = "/games/{$joined['game']['id']}/state";
            $state = $world->api->call('GET', $path, $joined['token'])['json']['game'];
            $check->same([1, $joined['playerId']], [count($state['players']), $state['hostId']], 'seul, et hôte');
            $check->same(true, $world->state($game)['rematch'], 'ancienne partie : relancée');
            $seen[$isSame ? 'entré dans la même' : 'en a créé une autre']++;
        }
        echo '          ', json_encode($seen, JSON_UNESCAPED_UNICODE), PHP_EOL;
    },
];
