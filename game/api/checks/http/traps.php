<?php

// Pièges par l'API : pose secrète, refus de la règle 25, déclenchement visible de
// tous, tour sauté, pièges du joueur parti. Les règles elles-mêmes sont vérifiées
// sans serveur, dans cases/traps-*.php.
// Partie à 2 : le joueur 0 (place 1) a la main ; version 3 après le lancement.
// Place 1 : case commune = progress.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Remplace la main d'un joueur dans la base (noms de cartes). */
$setHand = fn (HttpWorld $world, int $playerId, array $cards) => $world->db->run(
    'UPDATE players SET hand = ?::jsonb WHERE id = ?',
    [json_encode($cards), $playerId],
);

/** Remplace les pièges d'une partie dans la base : [[poseur, carte, case], …]. */
$setTraps = fn (HttpWorld $world, int $gameId, array $traps) => $world->db->run(
    'UPDATE games SET traps = ?::jsonb WHERE id = ?',
    [json_encode(array_map(fn ($t) => ['ownerId' => $t[0], 'card' => $t[1], 'square' => $t[2]], $traps)), $gameId],
);

/** Pièges, main et tour sauté d'un joueur, lus directement dans la base. */
$inBase = fn (HttpWorld $world, int $gameId, int $playerId): array => [
    json_decode($world->db->fetchOne('SELECT traps FROM games WHERE id = ?', [$gameId])['traps'], true),
    json_decode($world->db->fetchOne('SELECT hand FROM players WHERE id = ?', [$playerId])['hand'], true),
    $world->db->fetchOne('SELECT skip_next FROM players WHERE id = ?', [$playerId])['skip_next'],
];

/** Réponse de GET state?since=… pour ce joueur. */
$since = fn (HttpWorld $world, array $game, int $player, int $version): array => $world->api->call(
    'GET',
    "/games/{$game['id']}/state?since=$version",
    $game['tokens'][$player],
)['json'];

$pose = fn (string $card, int $square, int $version = 3): array => ['type' => 'card', 'version' => $version, 'card' => $card, 'square' => $square];

return [
    'Pose : le poseur voit son piège, l’autre joueur rien du tout' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $inBase, $since, $pose): void {
        $game = $world->newStartedGame(2);
        [$owner, $other] = $game['players'];
        $setHand($world, $owner, ['pitTrap', 'loadedDice']);
        $setHand($world, $other, ['forcePush', 'cursedRoll']);
        $squares = array_values(array_diff(range(0, 55), [0, 9, 14, 23, 28, 37, 42, 51]));
        $check->same(['card' => 'pitTrap', 'squares' => $squares], $world->state($game)['turn']['cards'][0], 'cases proposées');

        $answer = $world->act($game, 0, $pose('pitTrap', 17));
        $check->same(200, $answer['status'], 'pose acceptée');
        $state = $answer['json']['game'];
        $check->same([[['card' => 'pitTrap', 'square' => 17]], ['loadedDice']], [$state['traps'], $state['hand']], 'vu par le poseur');
        $check->sameJson([['type' => 'trapSet', 'version' => 4, 'playerId' => $owner, 'card' => 'pitTrap', 'square' => 17]], $answer['json']['events'], 'événement du poseur');
        $check->sameJson([[['ownerId' => $owner, 'card' => 'pitTrap', 'square' => 17]], ['loadedDice'], false], $inBase($world, $game['id'], $owner), 'base');

        $read = $since($world, $game, 1, 3);
        $check->sameJson([['type' => 'trapSet', 'version' => 4, 'playerId' => $owner, 'card' => null, 'square' => null]], $read['events'], 'événement de l’autre');
        $check->same([[], [1, 2]], [$read['game']['traps'], array_column($read['game']['players'], 'handCount')], 'vu par l’autre');
        $check->same(false, str_contains(json_encode($read), 'pitTrap'), 'la sorte du piège n’apparaît nulle part');
        $check->same([false, false], array_column($read['game']['players'], 'skipNext'), 'personne ne saute son tour');
        $check->same(['remaining' => 10, 'discarded' => 0], $read['game']['deck'], 'ni défausse ni paquet');
    },
    'Piège d’un autre sur la case : 422, rien d’enregistré, on réessaie ailleurs' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $setTraps, $inBase, $pose): void {
        $game = $world->newStartedGame(2);
        [$owner, $other] = $game['players'];
        $setHand($world, $owner, ['spikeTrap']);
        $setTraps($world, $game['id'], [[$other, 'pitTrap', 20]]);
        $check->true(in_array(20, $world->state($game)['turn']['cards'][0]['squares'], true), 'case 20 proposée quand même');

        $answer = $world->act($game, 0, $pose('spikeTrap', 20));
        $world->expectError(422, 'ILLEGAL_CARD', $answer);
        $check->same('Un piège est déjà caché sur cette case.', $answer['json']['error']['message'], 'message de la règle 25');
        $check->same([3, 0], [$world->state($game)['version'], $world->countEvents($game['id'], 'trapSet')], 'rien d’enregistré');
        $check->sameJson([[['ownerId' => $other, 'card' => 'pitTrap', 'square' => 20]], ['spikeTrap'], false], $inBase($world, $game['id'], $owner), 'base inchangée');

        $check->same(200, $world->act($game, 0, $pose('spikeTrap', 21))['status'], 'posé ailleurs, même tour');
    },
    'Données invalides : INVALID_ACTION ; case interdite : ILLEGAL_CARD' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $pose): void {
        $game = $world->newStartedGame(2);
        $setHand($world, $game['players'][0], ['pitTrap']);
        $card = ['type' => 'card', 'version' => 3, 'card' => 'pitTrap'];

        foreach ([[[], ['square']], [['square' => '17'], ['square']], [['square' => 1.5], ['square']], [['square' => 3, 'face' => 1], ['face']]] as [$fields, $invalid]) {
            $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $card + $fields), ['fields' => $invalid]);
        }

        foreach ([56, -1, 9, 0] as $square) {
            $world->expectError(422, 'ILLEGAL_CARD', $world->act($game, 0, $pose('pitTrap', $square)));
        }

        $world->expectError(403, 'NOT_YOUR_TURN', $world->act($game, 1, $pose('pitTrap', 3)));
        $world->expectError(409, 'STALE_VERSION', $world->act($game, 0, $pose('pitTrap', 3, 2)), ['currentVersion' => 3]);
        $check->same(3, $world->state($game)['version'], 'version inchangée');
    },
    'Fosse : visible de tous, pas de relance, tour sauté et enregistré' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setTraps, $inBase, $since): void {
        $game = $world->newStartedGame(2);
        [$victim, $owner] = $game['players'];
        // Chevalier en 10 ; la face 6 l'amène en case 16, sur la Fosse cachée par l'autre.
        $world->setPawns($victim, [null, 10, null, null]);
        $setTraps($world, $game['id'], [[$owner, 'pitTrap', 16]]);
        $world->setFaceToPlay($game['id'], 6);

        $answer = $world->act($game, 0, ['type' => 'move', 'version' => 3, 'pawn' => 1]);
        $check->same(200, $answer['status'], 'déplacement accepté');
        [$moved, $sprung] = $answer['json']['events'];
        $check->same(['moved', false], [$moved['type'], $moved['extraRoll']], 'pas de relance');
        $expected = [
            'type' => 'trapTriggered', 'version' => 4, 'playerId' => $victim, 'ownerId' => $owner, 'card' => 'pitTrap',
            'square' => 16, 'pawn' => 1, 'from' => 16, 'to' => 16, 'turnLost' => true,
        ];
        $check->sameJson($expected, $sprung, 'piège pour la victime');
        $check->sameJson($expected, $since($world, $game, 1, 3)['events'][1], 'piège pour le poseur');
        $state = $world->state($game, 1);
        $check->same([[true, false], $owner, []], [array_column($state['players'], 'skipNext'), $state['turn']['playerId'], $state['traps']], 'état');
        [$traps, , $skipNext] = $inBase($world, $game['id'], $victim);
        $check->same([[], true], [$traps, $skipNext], 'base : piège retiré, tour à sauter');

        // Le temps de l'autre joueur s'écoule : le tour de la victime est sauté.
        $world->setDeadline($game['id'], -1);
        $read = $since($world, $game, 0, 4);
        $types = array_map(fn ($e) => [$e['type'], $e['playerId']], $read['events']);
        $check->same([['timedOut', $owner], ['turnSkipped', $victim], ['cardDrawn', $owner]], $types, 'tour sauté');
        $check->same([[false, false], $owner], [array_column($read['game']['players'], 'skipNext'), $read['game']['turn']['playerId']], 'l’autre rejoue');
        $check->same(false, $inBase($world, $game['id'], $victim)[2], 'skip_next remis à faux');
    },
    'Joueur parti : ses pièges disparaissent sans rien dire, cartes à la défausse' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $inBase, $since, $pose): void {
        $game = $world->newStartedGame(3);
        $setHand($world, $game['players'][0], ['spikeTrap']);
        $world->act($game, 0, $pose('spikeTrap', 30));
        $before = $world->state($game, 1)['deck']['discarded'];

        $check->same(204, $world->leave($game, 0)['status'], 'départ');
        $read = $since($world, $game, 1, 4);
        $check->same([], array_values(array_filter($read['events'], fn ($e) => str_starts_with($e['type'], 'trap'))), 'aucun événement de piège');
        $check->same([[], $before + 1], [$inBase($world, $game['id'], $game['players'][1])[0], $read['game']['deck']['discarded']], 'piège à la défausse');
    },
];
