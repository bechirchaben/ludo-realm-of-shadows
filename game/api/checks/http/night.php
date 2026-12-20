<?php

// Tour Nocturne par l'API : horloge, vue filtrée, événements relus par chacun, ce que
// garde la base, Coup de bouclier à l'aveugle et ses erreurs. Toutes les situations
// sont vérifiées sans serveur, dans cases/night-*.php.
// Partie à 2 : le joueur 0 est en place 1 (case = progress), le joueur 1 en place 3
// (case = progress + 28, moins 56). Après le lancement, la version vaut 3.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Partie à 2 où le joueur 0 a la main, avec ces positions, la nuit (tour complet 6). Version 3. */
$prepare = function (HttpWorld $world, array $mine, array $theirs, int $round = 6): array {
    $game = $world->newStartedGame(2);
    $world->setPawns($game['players'][0], $mine);
    $world->setPawns($game['players'][1], $theirs);
    $world->setClock($game['id'], $round);

    return $game;
};

/** [progress, hidden] des personnages de ce joueur, dans un état lu. */
$pawnsOf = fn (array $state, int $index): array => array_map(
    fn (array $pawn) => [$pawn['progress'], $pawn['hidden']],
    $state['players'][$index]['pawns'],
);

return [
    'Une nouvelle partie commence au premier tour complet, de jour' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(2);
        $check->same(['phase' => 'day', 'round' => 1, 'roundsLeft' => 5], $world->state($game)['clock'], 'horloge');
        $row = $world->db->fetchOne('SELECT clock_round, clock_phase, clock_first_seat FROM games WHERE id = ?', [$game['id']]);
        $check->same([1, 'day', 1], [$row['clock_round'], $row['clock_phase'], $row['clock_first_seat']], 'colonnes');
    },
    'La nuit, l’état ne donne aucune position adverse du circuit ni du couloir' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $pawnsOf): void {
        $game = $prepare($world, [null, 20, 57, 60], [null, 52, 57, 60]);
        $mine = $world->state($game, 0);
        $theirs = $world->state($game, 1);
        $check->same(['phase' => 'night', 'round' => 6, 'roundsLeft' => 2], $mine['clock'], 'horloge');
        $check->same([[null, false], [20, false], [57, false], [60, false]], $pawnsOf($mine, 0), 'les siens');
        $check->same([[null, false], [null, true], [null, true], [60, false]], $pawnsOf($mine, 1), 'les adversaires');
        $check->same([[null, false], [null, true], [null, true], [60, false]], $pawnsOf($theirs, 0), 'vus par l’autre');
        $check->same([[], []], [$theirs['turn']['moves'], $theirs['turn']['powers']], 'rien de proposé à l’autre');
    },
    'Capture surprise : chacun relit sa version, la base ne garde que la plus cachée' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $pawnsOf): void {
        // Mage en 10 ; Mage adverse en case 13 (progress 41).
        $game = $prepare($world, [null, null, 10, null], [null, null, 41, null]);
        $world->setFaceToPlay($game['id'], 3);
        $preview = $world->state($game, 0)['turn']['moves'];
        $check->same([[2, 13, []]], array_map(fn ($move) => [$move['pawn'], $move['to'], $move['captured']], $preview), 'aperçu sans capture');

        $answer = $world->act($game, 0, ['type' => 'move', 'version' => 3, 'pawn' => 2]);
        $check->same(200, $answer['status'], 'déplacement accepté');
        $captured = [['playerId' => $game['players'][1], 'pawn' => 2]];
        $own = $answer['json']['events'][0];
        $check->sameJson(['moved', 2, 10, 13, $captured, false], [$own['type'], $own['pawn'], $own['from'], $own['to'], $own['captured'], $own['hidden']], 'celui qui joue');

        $read = $world->api->call('GET', "/games/{$game['id']}/state?since=3", $game['tokens'][1])['json'];
        $seen = $read['events'][0];
        $check->sameJson(
            ['moved', null, null, null, $captured, true, false, false],
            [$seen['type'], $seen['pawn'], $seen['from'], $seen['to'], $seen['captured'], $seen['hidden'], $seen['trot'], $seen['shadow']],
            'le capturé ne sait pas qui ni d’où',
        );
        $check->same([[null, false], [null, false], [null, true], [null, false]], $pawnsOf($read['game'], 0), 'position relue cachée');

        $row = $world->db->fetchOne("SELECT data, secret FROM actions WHERE game_id = ? AND type = 'moved'", [$game['id']]);
        $data = json_decode($row['data'], true);
        $secret = json_decode($row['secret'], true);
        $check->same([null, null, null, true], [$data['pawn'], $data['from'], $data['to'], $data['hidden']], 'colonne data : la version la plus cachée');
        $check->same(
            [(string) $game['players'][0], (string) $game['players'][1]],
            array_map('strval', array_keys($secret['views'])),
            'une version par joueur dans secret',
        );
    },
    'Voleur la nuit : 2 cases de plus dans l’aperçu et le coup' => function (HttpWorld $world, Checker $check) use ($prepare): void {
        $game = $prepare($world, [null, null, null, 10], [null, null, null, null]);
        $world->setFaceToPlay($game['id'], 3);
        $move = $world->state($game, 0)['turn']['moves'][0];
        $check->same([3, 15, true, false], [$move['pawn'], $move['to'], $move['shadow'], $move['trot']], 'aperçu');
        $answer = $world->act($game, 0, ['type' => 'move', 'version' => 3, 'pawn' => 3]);
        $check->same([200, 15, true], [$answer['status'], $answer['json']['events'][0]['to'], $answer['json']['events'][0]['shadow']], 'coup');
    },
    'Bouclier à l’aveugle : proposé, joué avec « side », relu par chacun' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare): void {
        // Chevalier en 20 ; Cheval adverse en case 21 (progress 49).
        $game = $prepare($world, [null, 20, null, null], [49, null, null, null]);
        $check->same(
            [['power' => 'shieldBash', 'pawn' => 1, 'targets' => [], 'blind' => true, 'sides' => ['ahead', 'behind']]],
            $world->state($game, 0)['turn']['powers'],
            'pouvoir proposé',
        );
        $body = ['type' => 'power', 'version' => 3, 'power' => 'shieldBash', 'pawn' => 1];
        $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $body + ['target' => ['playerId' => $game['players'][1], 'pawn' => 0]]), ['fields' => ['target', 'side']]);
        $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $body + ['side' => 'left']), ['fields' => ['side']]);

        $answer = $world->act($game, 0, $body + ['side' => 'ahead']);
        $check->same(200, $answer['status'], 'pouvoir accepté');
        $common = ['type' => 'powerUsed', 'version' => 4, 'playerId' => $game['players'][0], 'power' => 'shieldBash', 'pawn' => 1, 'side' => 'ahead', 'blind' => true];
        $check->sameJson([$common + [
            'target' => null, 'from' => 20, 'to' => 20, 'targetFrom' => null, 'targetTo' => null, 'captured' => null, 'resisted' => null,
        ]], $answer['json']['events'], 'le Chevalier ne sait pas qui il a touché');

        $read = $world->api->call('GET', "/games/{$game['id']}/state?since=3", $game['tokens'][1])['json'];
        $check->sameJson([$common + [
            'target' => ['playerId' => $game['players'][1], 'pawn' => 0], 'from' => 20, 'to' => 20,
            'targetFrom' => 49, 'targetTo' => 46, 'captured' => [], 'resisted' => [],
        ]], $read['events'], 'le repoussé voit tout');
        $check->same(46, $read['game']['players'][1]['pawns'][0]['progress'], 'il a reculé de 3');
    },
    'Le jour, « side » est refusé ; la nuit, le Vol sur un adversaire aussi' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare): void {
        $game = $prepare($world, [null, 20, null, 10], [41, null, null, null], 1);
        $body = ['type' => 'power', 'version' => 3, 'power' => 'shieldBash', 'pawn' => 1, 'side' => 'ahead'];
        $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $body), ['fields' => ['side', 'target']]);

        $world->setClock($game['id'], 6);
        $steal = ['type' => 'power', 'version' => 3, 'power' => 'steal', 'pawn' => 3, 'target' => ['playerId' => $game['players'][1], 'pawn' => 0]];
        $answer = $world->act($game, 0, $steal);
        $world->expectError(422, 'ILLEGAL_POWER', $answer);
        $check->same('Le Vol à la tire sur un adversaire est impossible la nuit.', $answer['json']['error']['message'], 'message');
        $check->same(1, $world->countEvents($game['id'], 'started'), 'rien d’enregistré');
    },
];
