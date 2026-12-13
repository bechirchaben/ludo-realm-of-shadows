<?php

// Plusieurs demandes exactement en même temps.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

return [
    '8 arrivées en même temps : jamais 5 joueurs ni deux fois la même place' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        for ($round = 0; $round < 3; $round++) {
            $game = $world->newGame(1);
            $requests = [];
            for ($i = 1; $i <= 8; $i++) {
                $requests[] = ['POST', '/games/join', null, ['code' => $game['code'], 'name' => "Invité $i"]];
            }
            $statuses = array_count_values(array_column($world->race($game, $requests), 'status'));
            ksort($statuses);
            $check->same([200 => 3, 409 => 5], $statuses, 'réponses');
            $state = $world->state($game);
            $check->same([1, 2, 3, 4], array_column($state['players'], 'seat'), 'places');
            $check->same(['waiting', 4], [$state['status'], $state['version']], 'statut et version');
            $check->same(0, $world->countEvents($game['id'], 'started'), 'aucun départ automatique');
        }
    },
    'Deux arrivées en même temps avec le même nom : une seule passe' => function (
        HttpWorld $world,
        Checker $check,
    ): void {
        $game = $world->newGame(1);
        $join = ['POST', '/games/join', null, ['code' => $game['code'], 'name' => 'Double']];
        $codes = array_map(
            fn (array $answer) => $answer['json']['error']['code'] ?? 'ok',
            $world->race($game, [$join, $join]),
        );
        sort($codes);
        $check->same(['NAME_TAKEN', 'ok'], $codes, 'réponses');
    },
    'Lancers simultanés avec la même version : un seul passe' => function (HttpWorld $world, Checker $check): void {
        for ($round = 0; $round < 5; $round++) {
            $game = $world->newStartedGame(4);
            // Toute face laisse le joueur 1 à l'étape « move » : les perdants
            // reçoivent donc toujours « version périmée ».
            $world->setPawns($game['players'][0], [10, 60, 60, 60]);
            $path = "/games/{$game['id']}/actions";
            $roll = ['POST', $path, $game['tokens'][0], ['type' => 'roll', 'version' => 5]];
            $answers = $world->race($game, [$roll, $roll, $roll, $roll]);
            $winners = array_filter($answers, fn (array $answer) => $answer['status'] === 200);
            $check->same(1, count($winners), 'lancers acceptés');

            foreach (array_diff_key($answers, $winners) as $answer) {
                $world->expectError(409, 'STALE_VERSION', $answer, ['currentVersion' => 6]);
            }

            $check->same(1, $world->countEvents($game['id'], 'rolled'), 'lancers enregistrés');
            $face = reset($winners)['json']['game']['lastRoll']['face'];
            $check->same($face, $world->state($game)['lastRoll']['face'], 'face gardée');
        }
    },
    'Déplacements simultanés : un seul passe' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(4);
        $world->setPawns($game['players'][0], [10, 20, 60, 60]);
        $world->act($game, 0, ['type' => 'roll', 'version' => 5]);
        $move = fn (int $pawn) => [
            'POST',
            "/games/{$game['id']}/actions",
            $game['tokens'][0],
            ['type' => 'move', 'version' => 6, 'pawn' => $pawn],
        ];
        $statuses = array_column($world->race($game, [$move(0), $move(1), $move(0)]), 'status');
        $check->same(1, count(array_keys($statuses, 200, true)), 'déplacements acceptés');
        $check->same(1, $world->countEvents($game['id'], 'moved'), 'déplacements enregistrés');
    },
];
