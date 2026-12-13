<?php

// Lancements et arrivées exactement en même temps.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** « ok », ou le code d'erreur de la réponse. */
$result = fn (array $answer) => $answer['json']['error']['code'] ?? 'ok';

/** Envoie ensemble un lancement et une arrivée ; on choisit lequel part en premier. */
$startAndJoin = function (HttpWorld $world, array $game, bool $startFirst) use ($result): array {
    $requests = [
        'start' => ['POST', "/games/{$game['id']}/start", $game['tokens'][0]],
        'join' => ['POST', '/games/join', null, ['code' => $game['code'], 'name' => 'Invité']],
    ];
    $names = $startFirst ? ['start', 'join'] : ['join', 'start'];
    $answers = $world->race($game, array_map(fn (string $name) => $requests[$name], $names));

    return array_map($result, array_combine($names, $answers));
};

return [
    'Lancements simultanés : la partie est lancée une seule fois' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($result): void {
        for ($round = 0; $round < 3; $round++) {
            $game = $world->newGame(2);
            $start = ['POST', "/games/{$game['id']}/start", $game['tokens'][0]];
            $results = array_map($result, $world->race($game, [$start, $start, $start, $start]));
            sort($results);
            $refused = 'GAME_ALREADY_STARTED';
            $check->same([$refused, $refused, $refused, 'ok'], $results, 'réponses');
            $state = $world->state($game);
            $check->same(['playing', 3], [$state['status'], $state['version']], 'statut et version');
            $check->same(1, $world->countEvents($game['id'], 'started'), 'un seul départ');
        }
    },
    'Lancement et arrivée simultanés : le joueur est dedans ou refusé' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($startAndJoin): void {
        $seen = ['ok' => 0, 'GAME_FULL' => 0];
        for ($round = 0; $round < 6; $round++) {
            $game = $world->newGame(2);
            $results = $startAndJoin($world, $game, $round % 2 === 0);
            $check->same('ok', $results['start'], 'lancement');
            $check->true(isset($seen[$results['join']]), "arrivée : {$results['join']}");
            $seen[$results['join']]++;

            $isIn = $results['join'] === 'ok';
            $state = $world->state($game);
            $check->same($isIn ? [1, 2, 3] : [1, 3], array_column($state['players'], 'seat'), 'places');
            $check->same(['playing', $isIn ? 4 : 3], [$state['status'], $state['version']], 'statut et version');
            $check->same($isIn ? 3 : 2, $world->countEvents($game['id'], 'joined'), 'arrivées enregistrées');
            $check->same(1, $world->countEvents($game['id'], 'started'), 'un seul départ');
        }
        echo "          arrivée acceptée {$seen['ok']} fois, refusée {$seen['GAME_FULL']} fois", PHP_EOL;
    },
    'Hôte seul, lancement et arrivée simultanés : lancée à 2, ou pas du tout' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($startAndJoin): void {
        $seen = ['ok' => 0, 'NOT_ENOUGH_PLAYERS' => 0];
        for ($round = 0; $round < 6; $round++) {
            $game = $world->newGame(1);
            $results = $startAndJoin($world, $game, $round % 2 === 0);
            $check->same('ok', $results['join'], 'arrivée');
            $check->true(isset($seen[$results['start']]), "lancement : {$results['start']}");
            $seen[$results['start']]++;

            $isStarted = $results['start'] === 'ok';
            $state = $world->state($game);
            $expected = $isStarted ? ['playing', 3] : ['waiting', 2];
            $check->same($expected, [$state['status'], $state['version']], 'statut et version');
            $check->same([1, 3], array_column($state['players'], 'seat'), 'places');
        }
        echo "          lancée {$seen['ok']} fois, refusée {$seen['NOT_ENOUGH_PLAYERS']} fois", PHP_EOL;
    },
];
