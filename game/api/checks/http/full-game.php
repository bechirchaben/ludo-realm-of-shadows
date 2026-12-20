<?php

// Une vraie partie complète, jouée par l'API avec le vrai dé.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/**
 * Applique un événement à un plateau tenu à part : il doit toujours rester égal
 * à l'état donné par le serveur.
 */
$applyEvent = function (array &$board, array $event): void {
    if ($event['type'] !== 'moved') {
        return;
    }

    $board[$event['playerId']][$event['pawn']] = $event['to'];

    foreach ($event['captured'] as $captured) {
        $board[$captured['playerId']][$captured['pawn']] = null;
    }
};

$readBoard = function (array $state): array {
    $board = [];
    foreach ($state['players'] as $player) {
        $board[$player['id']] = array_column($player['pawns'], 'progress');
    }

    return $board;
};

/** [progress, hidden] de chaque personnage, tels que le joueur les reçoit. */
$readView = function (array $state): array {
    $view = [];
    foreach ($state['players'] as $player) {
        $view[$player['id']] = array_map(fn (array $pawn) => [$pawn['progress'], $pawn['hidden']], $player['pawns']);
    }

    return $view;
};

/**
 * Ce que ce joueur doit recevoir du plateau : la nuit, aucune position adverse du
 * circuit ni des couloirs (règle 33) ; le jour, tout.
 */
$expectedView = function (array $board, array $state): array {
    $isNight = ($state['clock']['phase'] ?? null) === 'night';
    $view = [];
    foreach ($board as $playerId => $pawns) {
        foreach ($pawns as $pawn => $progress) {
            $hidden = $isNight && $playerId !== $state['you'] && $progress !== null && $progress < 60;
            $view[$playerId][$pawn] = [$hidden ? null : $progress, $hidden];
        }
    }

    return $view;
};

/**
 * La nuit, un autre joueur reçoit sa version du déplacement : ni personnage, ni
 * trajet, sauf une arrivée (règle 33). Vérifie ce qui ne doit pas fuir et dit si
 * l'événement était caché.
 */
$checkHiddenMove = function (Checker $check, array $own, array $seen): bool {
    if ($seen['type'] !== 'moved' || !($seen['hidden'] ?? false)) {
        return false;
    }

    $check->same(
        [$own['type'], $own['version'], $own['playerId'], $own['arrived'], $own['extraRoll']],
        [$seen['type'], $seen['version'], $seen['playerId'], $seen['arrived'], $seen['extraRoll']],
        'déplacement de nuit : le même coup',
    );
    $check->same(
        $own['arrived'] ? [$own['pawn'], null, 60] : [null, null, null],
        [$seen['pawn'], $seen['from'], $seen['to']],
        'déplacement de nuit : rien du trajet',
    );

    return true;
};

/** Joue le personnage le plus avancé : les parties sont plus courtes. */
$choosePawn = function (array $state, array $board): int {
    $turn = $state['turn'];
    $movable = array_column($turn['moves'], 'pawn');
    usort($movable, fn (int $a, int $b) => $board[$turn['playerId']][$b] <=> $board[$turn['playerId']][$a]);

    return $movable[0];
};

$cases = [];

foreach ([2, 3, 4] as $playerCount) {
    $title = "Partie complète à $playerCount, du premier lancer au classement";
    $cases[$title] = function (HttpWorld $world, Checker $check) use (
        $applyEvent,
        $readBoard,
        $readView,
        $expectedView,
        $checkHiddenMove,
        $choosePawn,
        $playerCount,
    ): void {
        $game = $world->newStartedGame($playerCount);
        $state = $world->state($game);
        $board = $readBoard($state);
        $faces = [];
        $turns = 0;

        while ($state['status'] === 'playing') {
            $before = $state;
            $turn = $state['turn'];
            $player = array_search($turn['playerId'], $game['players'], true);
            $body = ['type' => $turn['step'], 'version' => $state['version']];
            if ($turn['step'] === 'move') {
                $body['pawn'] = $choosePawn($state, $board);
            }

            $answer = $world->act($game, $player, $body);
            $check->same(200, $answer['status'], "{$turn['step']} en version {$state['version']}");
            $state = $answer['json']['game'];
            $check->same($before['version'] + 1, $state['version'], 'version');

            if ($turn['step'] === 'move') {
                // Le coup joué est exactement celui que le serveur avait annoncé.
                // La nuit, sauf la capture : l'aperçu n'en annonce aucune (capture surprise).
                $preview = array_column($turn['moves'], null, 'pawn')[$body['pawn']];
                if (($before['clock']['phase'] ?? null) === 'night') {
                    $check->same([], $preview['captured'], 'aperçu de nuit : aucune capture annoncée');
                    unset($preview['captured']);
                }
                foreach ($preview as $field => $value) {
                    $check->sameJson($value, $answer['json']['events'][0][$field], "aperçu : $field");
                }
            }

            foreach ($answer['json']['events'] as $event) {
                $check->same($state['version'], $event['version'], "version de l'événement");
                $applyEvent($board, $event);
                if ($event['type'] === 'rolled') {
                    $faces[$event['face']] = ($faces[$event['face']] ?? 0) + 1;
                }
            }
            $check->same($expectedView($board, $state), $readView($state), 'plateau reconstruit avec les événements');

            if (($state['turn']['playerId'] ?? null) === $turn['playerId']) {
                $check->true($state['turn']['remainingMs'] <= $turn['remainingMs'], 'minuteur jamais relancé en cours de tour');
            } else {
                $turns++;
            }

            // Un autre joueur se synchronise avec la version précédente.
            if ($state['version'] % 10 === 0) {
                $path = "/games/{$game['id']}/state?since={$before['version']}";
                $other = $world->api->call('GET', $path, $game['tokens'][($player + 1) % $playerCount])['json'];
                // Mêmes événements, sauf le nom des cartes piochées : chacun ne voit que les siennes.
                $reader = $game['players'][($player + 1) % $playerCount];
                $hide = fn (array $events): array => array_map(
                    fn (array $e) => $e['type'] === 'cardDrawn' ? array_replace($e, ['cards' => null]) : $e,
                    $events,
                );
                $own = $answer['json']['events'];
                $check->same(count($own), count($other['events']), 'autant d’événements pour les autres');
                foreach ($other['events'] as $index => $event) {
                    if ($checkHiddenMove($check, $own[$index], $event)) {
                        $own[$index] = $other['events'][$index];
                    }
                }
                $check->same($hide($own), $hide($other['events']), 'mêmes événements pour les autres');
                foreach ($other['events'] as $event) {
                    if ($event['type'] === 'cardDrawn') {
                        $check->same($event['playerId'] === $reader, $event['cards'] !== null, 'cartes piochées : seulement les siennes');
                    }
                }
                $check->same($expectedView($board, $other['game']), $readView($other['game']), 'même plateau pour les autres');
            }
        }

        $ranks = array_column($state['players'], 'rank');
        sort($ranks);
        $check->same(range(1, $playerCount), $ranks, 'classement');
        $check->same(['finished', null], [$state['status'], $state['turn']], 'fin');
        $events = $answer['json']['events'];
        $check->same(['moved', 'finished', 'gameOver'], array_column($events, 'type'), 'derniers événements');
        $winner = array_search(1, array_column($state['players'], 'rank', 'id'), true);
        $check->same($winner, $events[2]['playerId'], 'vainqueur annoncé');
        $check->same(6, count($faces), 'les 6 faces sont sorties');

        $late = $world->act($game, 0, ['type' => 'roll', 'version' => $state['version']]);
        $world->expectError(409, 'GAME_NOT_PLAYING', $late);
        $world->expectError(409, 'GAME_ALREADY_STARTED', $world->start($game));

        $all = $world->api->call('GET', "/games/{$game['id']}/state?since=0", $game['tokens'][0])['json']['events'];
        $check->same(50, count($all), 'au plus 50 événements');
        $check->same('gameOver', end($all)['type'], 'les plus récents, dans l’ordre');

        $join = $world->api->call('POST', '/games/join', null, ['code' => $game['code'], 'name' => 'Tard']);
        $world->expectError(409, 'GAME_FULL', $join);

        ksort($faces);
        echo "          $turns tours, {$state['version']} versions, faces : ", json_encode($faces), PHP_EOL;
    };
}

return $cases;
