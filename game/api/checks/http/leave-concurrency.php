<?php

// Des départs exactement en même temps qu'autre chose.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** « ok », ou le code d'erreur de la réponse. */
$result = fn (array $answer) => $answer['json']['error']['code'] ?? 'ok';

$leave = fn (array $game, int $player): array => ['POST', "/games/{$game['id']}/leave", $game['tokens'][$player]];

/**
 * Envoie ensemble deux demandes nommées ; un tour sur deux, la seconde part d'abord.
 *
 * @return array<string, string> résultat de chaque demande
 */
$raceBoth = function (HttpWorld $world, array $game, array $requests, int $round) use ($result): array {
    if ($round % 2 === 1) {
        $requests = array_reverse($requests);
    }

    return array_combine(array_keys($requests), array_map($result, $world->race($game, array_values($requests))));
};

/** Compte les déroulements vus, pour montrer lesquels se sont produits. */
$print = function (array $seen): void {
    ksort($seen);
    echo '          ', json_encode($seen, JSON_UNESCAPED_UNICODE), PHP_EOL;
};

return [
    'Quitter deux fois en même temps : un départ, un 401' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($result, $leave): void {
        foreach ([$world->newGame(1), $world->newGame(2), $world->newStartedGame(3)] as $game) {
            $results = array_map($result, $world->race($game, [$leave($game, 0), $leave($game, 0)]));
            sort($results);
            $check->same(['UNAUTHENTICATED', 'ok'], $results, 'réponses');
            if ($world->exists($game['id'])) {
                $check->same(1, $world->countEvents($game['id'], 'left'), 'un seul départ enregistré');
            }
        }
    },
    'Départ du seul joueur et arrivée : hôte remplacé, ou partie supprimée' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($leave, $raceBoth, $print): void {
        $seen = [];
        for ($round = 0; $round < 6; $round++) {
            $game = $world->newGame(1);
            $results = $raceBoth($world, $game, [
                'leave' => $leave($game, 0),
                'join' => ['POST', '/games/join', null, ['code' => $game['code'], 'name' => 'Invité']],
            ], $round);
            $check->same('ok', $results['leave'], 'départ');
            $check->true(in_array($results['join'], ['ok', 'GAME_NOT_FOUND'], true), "arrivée : {$results['join']}");
            $check->same($results['join'] === 'ok', $world->exists($game['id']), 'partie gardée');
            $seated = $world->db->fetchAll(
                'SELECT seat FROM players WHERE game_id = ? AND left_at IS NULL',
                [$game['id']],
            );
            $check->same($results['join'] === 'ok' ? [['seat' => 3]] : [], $seated, 'joueurs présents');
            $seen[$results['join']] = ($seen[$results['join']] ?? 0) + 1;
        }
        $print($seen);
    },
    "L'invité part pendant le lancement : jamais de partie en cours à un joueur" => function (
        HttpWorld $world,
        Checker $check,
    ) use ($leave, $raceBoth, $print): void {
        $seen = [];
        for ($round = 0; $round < 6; $round++) {
            $game = $world->newGame(2);
            $results = $raceBoth($world, $game, [
                'leave' => $leave($game, 1),
                'start' => ['POST', "/games/{$game['id']}/start", $game['tokens'][0]],
            ], $round);
            $check->same('ok', $results['leave'], 'départ');
            $state = $world->state($game);
            // Lancée d'abord : le départ la termine. Départ d'abord : elle attend toujours.
            $expected = ['ok' => ['finished', 4, 2], 'NOT_ENOUGH_PLAYERS' => ['waiting', 3, 1]][$results['start']];
            $check->same($expected, [$state['status'], $state['version'], count($state['players'])], 'état');
            $seen[$results['start']] = ($seen[$results['start']] ?? 0) + 1;
        }
        $print($seen);
    },
    'Départ et lancer simultanés : le lancer passe avant, ou il est refusé' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($leave, $raceBoth, $print): void {
        $seen = [];
        for ($round = 0; $round < 8; $round++) {
            $game = $world->newStartedGame(3);
            $world->setPawns($game['players'][0], [10, 60, 60, 60]);
            // Une fois sur deux, celui qui part est aussi celui qui lance.
            $leaver = intdiv($round, 2) % 2;
            $results = $raceBoth($world, $game, [
                'leave' => $leave($game, $leaver),
                'roll' => ['POST', "/games/{$game['id']}/actions", $game['tokens'][0], ['type' => 'roll', 'version' => 4]],
            ], $round);
            $check->same('ok', $results['leave'], 'départ');
            $refusal = $leaver === 0 ? 'UNAUTHENTICATED' : 'STALE_VERSION';
            $check->true(in_array($results['roll'], ['ok', $refusal], true), "lancer : {$results['roll']}");

            $isRolled = $results['roll'] === 'ok';
            $state = $world->state($game, 2);
            $check->same($isRolled ? 6 : 5, $state['version'], 'version');
            $check->same((int) $isRolled, $world->countEvents($game['id'], 'rolled'), 'lancers enregistrés');
            $check->same([true, 3], [$state['players'][$leaver]['left'], $state['players'][$leaver]['rank']], 'parti');
            $expected = $leaver === 0 ? [$game['players'][1], 'roll'] : [$game['players'][0], $isRolled ? 'move' : 'roll'];
            $check->same($expected, [$state['turn']['playerId'], $state['turn']['step']], 'tour');
            $seen[$results['roll']] = ($seen[$results['roll']] ?? 0) + 1;
        }
        $print($seen);
    },
    'À 4, trois départs simultanés : rangs tous différents, le dernier gagne' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($leave, $result): void {
        $game = $world->newStartedGame(4);
        $answers = $world->race($game, [$leave($game, 0), $leave($game, 1), $leave($game, 3)]);
        $check->same(['ok', 'ok', 'ok'], array_map($result, $answers), 'réponses');
        $state = $world->state($game, 2);
        $ranks = array_column($state['players'], 'rank');
        $check->same(['finished', 1], [$state['status'], $ranks[2]], 'fin');
        sort($ranks);
        $check->same([1, 2, 3, 4], $ranks, 'classement');
    },
];
