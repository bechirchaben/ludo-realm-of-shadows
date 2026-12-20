<?php

// Pouvoirs des héros par l'API : action « power », turn.powers, shielded, Saut du
// Cheval, événement « powerUsed », erreurs dans l'ordre du contrat. Toutes les
// situations sont vérifiées sans serveur, dans cases/powers-*.php.
// Partie à 2 : le joueur 0 est en place 1 (case = progress), le joueur 1 en place 3
// (case = progress + 28, moins 56). Après le lancement, la version vaut 3.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Partie à 2 où le joueur 0 a la main, avec ces positions. Version 3. */
$prepare = function (HttpWorld $world, array $mine, array $theirs): array {
    $game = $world->newStartedGame(2);
    $world->setPawns($game['players'][0], $mine);
    $world->setPawns($game['players'][1], $theirs);

    return $game;
};

/** Corps d'une action « power » du joueur 0 sur le personnage $targetPawn du joueur 1. */
$body = fn (array $game, int $version, string $power, int $pawn, int $targetPawn = 0): array => [
    'type' => 'power',
    'version' => $version,
    'power' => $power,
    'pawn' => $pawn,
    'target' => ['playerId' => $game['players'][1], 'pawn' => $targetPawn],
];

return [
    'Coup de bouclier : proposé, joué, puis relu par l’autre joueur' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $body): void {
        // Chevalier en 20, Mage sur l'étoile 9 ; le Cheval adverse en 49 = case 21.
        $game = $prepare($world, [null, 20, 9, null], [49, null, null, null]);
        $opponent = $game['players'][1];
        $state = $world->state($game);
        $check->same([
            ['power' => 'shieldBash', 'pawn' => 1, 'targets' => [
                ['playerId' => $opponent, 'pawn' => 0, 'to' => 20, 'targetTo' => 46, 'captured' => [], 'resisted' => []],
            ]],
        ], $state['turn']['powers'], 'pouvoirs proposés');
        $check->same(false, $state['turn']['powerUsed'], 'pouvoir libre');
        $check->same([false, false, true, false], array_column($state['players'][0]['pawns'], 'shielded'), 'Mage sur une étoile');

        $answer = $world->act($game, 0, $body($game, 3, 'shieldBash', 1));
        $check->same(200, $answer['status'], 'pouvoir accepté');
        $expected = [
            'type' => 'powerUsed', 'version' => 4, 'playerId' => $game['players'][0], 'power' => 'shieldBash',
            'pawn' => 1, 'target' => ['playerId' => $opponent, 'pawn' => 0], 'from' => 20, 'to' => 20,
            'targetFrom' => 49, 'targetTo' => 46, 'captured' => [], 'resisted' => [],
        ];
        $check->sameJson([$expected], $answer['json']['events'], 'événement');
        $turn = $answer['json']['game']['turn'];
        $check->same(
            [$game['players'][0], 'roll', true, []],
            [$turn['playerId'], $turn['step'], $turn['powerUsed'], $turn['powers']],
            'même tour, pouvoir utilisé',
        );
        $check->true($turn['remainingMs'] <= $state['turn']['remainingMs'], 'même minuteur');

        $read = $world->api->call('GET', "/games/{$game['id']}/state?since=3", $game['tokens'][1])['json'];
        $check->sameJson([$expected], $read['events'], 'événement relu par l’autre');
        $check->same(46, $read['game']['players'][1]['pawns'][0]['progress'], 'position relue');
        $row = $world->db->fetchOne("SELECT automatic FROM actions WHERE game_id = ? AND type = 'powerUsed'", [$game['id']]);
        $check->same(false, $row['automatic'], 'enregistré comme une demande du joueur');

        $check->same(200, $world->act($game, 0, ['type' => 'roll', 'version' => 4])['status'], 'lancer ensuite');
    },
    'Échange : cible proposée, échange joué ; adversaire protégé par son Mage' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $body): void {
        // Mage en 20. Joueur 1 : Cheval en 52 (case 24), Mage en 9 (étoile 37), Voleur
        // en 11 (case 39), protégé par son Mage.
        $game = $prepare($world, [null, null, 20, null], [52, null, 9, 11]);
        $state = $world->state($game);
        $check->same([false, false, true, true], array_column($state['players'][1]['pawns'], 'shielded'), 'protégés');
        $check->same([
            ['power' => 'swap', 'pawn' => 2, 'targets' => [
                ['playerId' => $game['players'][1], 'pawn' => 0, 'to' => 24, 'targetTo' => 48, 'captured' => [], 'resisted' => []],
            ]],
        ], $state['turn']['powers'], 'pouvoirs proposés');

        $answer = $world->act($game, 0, $body($game, 3, 'swap', 2));
        $check->same(200, $answer['status'], 'échange accepté');
        $event = $answer['json']['events'][0];
        $check->same([20, 24, 52, 48], [$event['from'], $event['to'], $event['targetFrom'], $event['targetTo']], 'événement');
        $players = $answer['json']['game']['players'];
        $check->same([24, 48], [$players[0]['pawns'][2]['progress'], $players[1]['pawns'][0]['progress']], 'positions');

        // Mage en 36 : le Voleur adverse (case 39) est à portée, mais protégé.
        $game = $prepare($world, [null, null, 36, null], [null, null, 9, 11]);
        $answer = $world->act($game, 0, $body($game, 3, 'swap', 2, 3));
        $world->expectError(422, 'ILLEGAL_POWER', $answer);
        $message = 'Le personnage visé est protégé par la Protection arcanique de son Mage.';
        $check->same($message, $answer['json']['error']['message'], 'message');
    },
    'Erreurs 4 à 8, dans l’ordre du contrat' => function (HttpWorld $world, Checker $check) use ($prepare, $body): void {
        $game = $prepare($world, [null, 20, null, null], [49, null, null, null]);
        $valid = $body($game, 3, 'shieldBash', 1);

        // 4 : action invalide, même si ce n'est pas son tour.
        $cases = [
            [['power' => 'jump'], ['power']],
            [['target' => ['playerId' => $game['players'][1]]], ['target']],
            [['target' => ['playerId' => (string) $game['players'][1], 'pawn' => 0]], ['target']],
            [['target' => 'Joueur 2'], ['target']],
            [['pawn' => 4, 'face' => 6], ['face', 'pawn']],
        ];
        foreach ($cases as [$change, $fields]) {
            foreach ([0, 1] as $player) {
                $answer = $world->act($game, $player, array_merge($valid, $change));
                $world->expectError(422, 'INVALID_ACTION', $answer, ['fields' => $fields]);
            }
        }
        $missing = $valid;
        unset($missing['target']);
        $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $missing), ['fields' => ['target']]);

        // 5 : pas son tour, même avec une version périmée ; 6 : version périmée, même illégale.
        $world->expectError(403, 'NOT_YOUR_TURN', $world->act($game, 1, $body($game, 1, 'swap', 2)));
        $world->expectError(409, 'STALE_VERSION', $world->act($game, 0, $body($game, 2, 'swap', 1)), ['currentVersion' => 3]);

        // 7 : pendant « move », ou après un lancer, même pour un pouvoir illégal.
        $world->setFaceToPlay($game['id'], 6);
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, $body($game, 3, 'swap', 1)));
        $world->db->run("UPDATE games SET turn_step = 'roll', turn_face = NULL WHERE id = ?", [$game['id']]);
        $world->setTurnFlags($game['id'], true);
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, $valid));
        $check->same([], $world->state($game)['turn']['powers'], 'rien de proposé après un lancer');

        // 8 : pouvoir refusé, avec la raison.
        $world->setTurnFlags($game['id'], false);
        $refusals = [
            [$body($game, 3, 'shieldBash', 2), 'Seul le Chevalier peut utiliser le Coup de bouclier.'],
            [$body($game, 3, 'swap', 2), 'Le Mage doit être sur le circuit pour utiliser son pouvoir.'],
            [$body($game, 3, 'shieldBash', 1, 1), "Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée)."],
            [array_merge($valid, ['target' => ['playerId' => 999_999_999, 'pawn' => 0]]), "Le personnage visé n'existe pas."],
        ];
        foreach ($refusals as [$request, $message]) {
            $answer = $world->act($game, 0, $request);
            $world->expectError(422, 'ILLEGAL_POWER', $answer);
            $check->same($message, $answer['json']['error']['message'], 'message');
        }
        $check->same(3, $world->state($game)['version'], 'rien ne change');
        $check->same(0, $world->countEvents($game['id'], 'powerUsed'), 'rien d’enregistré');

        // Un seul pouvoir par tour.
        $check->same(200, $world->act($game, 0, $valid)['status'], 'premier pouvoir');
        $answer = $world->act($game, 0, $body($game, 4, 'shieldBash', 1));
        $world->expectError(422, 'ILLEGAL_POWER', $answer);
        $check->same('Vous avez déjà utilisé un pouvoir pendant ce tour.', $answer['json']['error']['message'], 'message');
    },
    'Saut du Cheval : proposé dans turn.moves, joué, pouvoir du tour utilisé' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare): void {
        // Cheval en 17 ; blocage adverse en 48 = case 20. Avec un 6 : saut jusqu'en 23.
        $game = $prepare($world, [17, 60, 60, 60], [48, 48, null, null]);
        $world->setFaceToPlay($game['id'], 6);
        $turn = $world->state($game)['turn'];
        $check->same(
            [['pawn' => 0, 'to' => 23, 'bounced' => false, 'trot' => false, 'shadow' => false, 'jump' => true, 'captured' => []]],
            $turn['moves'],
            'saut proposé',
        );

        $answer = $world->act($game, 0, ['type' => 'move', 'version' => 3, 'pawn' => 0]);
        $check->same(200, $answer['status'], 'saut joué');
        $event = $answer['json']['events'][0];
        $check->same([true, 23, true], [$event['jump'], $event['to'], $event['extraRoll']], 'événement');

        // Relu depuis la base : relance après le 6, pouvoir du tour déjà utilisé.
        $turn = $world->state($game)['turn'];
        $check->same([$game['players'][0], 'roll', true, []], [$turn['playerId'], $turn['step'], $turn['powerUsed'], $turn['powers']], 'relance');
        $row = $world->db->fetchOne('SELECT turn_rolled, turn_power_used FROM games WHERE id = ?', [$game['id']]);
        $check->same([true, true], [$row['turn_rolled'], $row['turn_power_used']], 'tour enregistré');
    },
    'Partie en cours avant la mise à jour : pas de pouvoir ce tour-là, puis normal' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $body): void {
        // La migration marque « déjà lancé » le tour en cours des parties commencées.
        // Le Cheval et le Chevalier du joueur 1 sont en 49 (case 21), à côté du Chevalier en 20.
        $game = $prepare($world, [null, 20, null, null], [49, 49, null, null]);
        $world->setTurnFlags($game['id'], true);
        $check->same([], $world->state($game)['turn']['powers'], 'rien de proposé');
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, $body($game, 3, 'shieldBash', 1)));

        // Tour suivant (temps écoulé) : le joueur 1 peut viser le Chevalier du joueur 0.
        $world->setDeadline($game['id'], -1);
        $turn = $world->state($game, 1)['turn'];
        $check->same([$game['players'][1], false], [$turn['playerId'], $turn['powerUsed']], 'nouveau tour');
        $check->same('shieldBash', $turn['powers'][0]['power'] ?? null, 'pouvoir proposé');
    },
    'Deux pouvoirs envoyés en même temps : un seul passe' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $body): void {
        $game = $prepare($world, [null, 20, null, null], [49, null, null, null]);
        $request = ['POST', "/games/{$game['id']}/actions", $game['tokens'][0], $body($game, 3, 'shieldBash', 1)];
        $statuses = array_column($world->race($game, [$request, $request]), 'status');
        sort($statuses);
        $check->same([200, 409], $statuses, 'statuts');
        $check->same(1, $world->countEvents($game['id'], 'powerUsed'), 'un seul enregistré');
    },
];
