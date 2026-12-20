<?php

// Recharge des pouvoirs (règle 38) et Vol à la main pleine (règle 39) par l'API :
// cooldown dans l'état, refus en recharge, turn.stealChoice, action « stealChoice »,
// événement « stealResolved » relu par chacun, temps écoulé, ce que garde la base.
// Toutes les situations sont vérifiées sans serveur, dans cases/powers-cooldown.php et
// cases/steal-choice.php. Partie à 3 : le joueur 0 est en place 1 (case = progress),
// le joueur 1 en place 2, le joueur 2 en place 3 (case = progress + 28, moins 56).
// Après le lancement, la version vaut 4.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

$fullHand = ['loadedDice', 'doubleSprint', 'cursedRoll', 'forcePush'];

/**
 * Partie à 3 : Voleur du joueur 0 en case 10, main pleine ; Cheval du joueur 2 en
 * case 13 (progress 41), qui n'a que la Fosse piégée. Le Vol est déjà joué : version 5.
 */
$stolen = function (HttpWorld $world, Checker $check) use ($fullHand): array {
    $game = $world->newStartedGame(3);
    $world->setPawns($game['players'][0], [null, null, null, 10]);
    $world->setPawns($game['players'][2], [41, null, null, null]);
    $world->setHand($game['players'][0], $fullHand);
    $world->setHand($game['players'][1], []);
    $world->setHand($game['players'][2], ['pitTrap']);
    $answer = $world->act($game, 0, [
        'type' => 'power', 'version' => 4, 'power' => 'steal', 'pawn' => 3,
        'target' => ['playerId' => $game['players'][2], 'pawn' => 0],
    ]);
    $check->same([200, 'pitTrap'], [$answer['status'], $answer['json']['events'][0]['stolen']], 'Vol à la main pleine accepté');

    return $game;
};

/** « stealResolved » relu par chaque joueur depuis la version 5. */
$resolvedFor = function (HttpWorld $world, array $game, int $player): array {
    $events = $world->api->call('GET', "/games/{$game['id']}/state?since=5", $game['tokens'][$player])['json']['events'];
    $found = array_values(array_filter($events, fn (array $event) => $event['type'] === 'stealResolved'));

    return array_intersect_key($found[0], array_flip(['playerId', 'kept', 'dropped', 'stolen', 'automatic']));
};

return [
    'Recharge : compteur visible de tous, pouvoir refusé en recharge' => function (HttpWorld $world, Checker $check): void {
        $game = $world->newStartedGame(2);
        // Mage en 20, Voleur en 23 : Échange entre alliés.
        $world->setPawns($game['players'][0], [null, null, 20, 23]);
        $swap = ['type' => 'power', 'version' => 3, 'power' => 'swap', 'pawn' => 2, 'target' => ['playerId' => $game['players'][0], 'pawn' => 3]];
        $check->same(200, $world->act($game, 0, $swap)['status'], 'Échange accepté');

        foreach ([0, 1] as $player) {
            $pawns = $world->state($game, $player)['players'][0]['pawns'];
            $check->same([0, 0, 3, 0], array_column($pawns, 'cooldown'), "recharges vues par le joueur $player");
        }
        $row = $world->db->fetchOne('SELECT cooldown FROM pawns WHERE player_id = ? AND pawn = 2', [$game['players'][0]]);
        $check->same(3, $row['cooldown'], 'enregistrée');

        // Comme un tour suivant : pouvoir du tour de nouveau libre, mais le Mage recharge.
        $world->setTurnFlags($game['id'], false, false);
        $check->same([], $world->state($game, 0)['turn']['powers'], 'pas proposé');
        $answer = $world->act($game, 0, ['version' => 4] + $swap);
        $world->expectError(422, 'ILLEGAL_POWER', $answer);
        $check->same('Pouvoir en recharge : le Mage pourra le réutiliser dans 3 tours.', $answer['json']['error']['message'], 'message');
    },
    'Vol à la main pleine : le choix attend, seul le Voleur voit la carte' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($stolen, $fullHand): void {
        $game = $stolen($world, $check);
        $thief = $world->state($game, 0);
        $check->same([['card' => 'pitTrap'], [], [], $fullHand], [$thief['turn']['stealChoice'], $thief['turn']['cards'], $thief['turn']['powers'], $thief['hand']], 'le Voleur');
        foreach ([1, 2] as $player) {
            $check->same(['card' => null], $world->state($game, $player)['turn']['stealChoice'], "le joueur $player");
        }
        $row = $world->db->fetchOne('SELECT turn_steal_card, turn_steal_victim FROM games WHERE id = ?', [$game['id']]);
        $check->same(['pitTrap', $game['players'][2]], [$row['turn_steal_card'], $row['turn_steal_victim']], 'enregistré');

        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, ['type' => 'roll', 'version' => 5]));
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, ['type' => 'card', 'version' => 5, 'card' => 'loadedDice', 'face' => 6]));
    },
    'Action « stealChoice » : corps invalides, indice hors de la main' => function (HttpWorld $world, Checker $check) use ($stolen): void {
        $game = $stolen($world, $check);
        $cases = [
            [['type' => 'stealChoice', 'version' => 5], ['drop']],
            [['type' => 'stealChoice', 'version' => 5, 'drop' => '1'], ['drop']],
            [['type' => 'stealChoice', 'version' => 5, 'drop' => 1.5], ['drop']],
            [['type' => 'stealChoice', 'version' => 5, 'drop' => true], ['drop']],
            [['type' => 'stealChoice', 'version' => 5, 'drop' => null, 'pawn' => 0], ['pawn']],
        ];
        foreach ($cases as [$body, $fields]) {
            $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $body), ['fields' => $fields]);
        }
        $answer = $world->act($game, 0, ['type' => 'stealChoice', 'version' => 5, 'drop' => 4]);
        $world->expectError(422, 'ILLEGAL_POWER', $answer);
        $world->expectError(403, 'NOT_YOUR_TURN', $world->act($game, 1, ['type' => 'stealChoice', 'version' => 5, 'drop' => null]));
        $check->same(5, $world->state($game, 0)['version'], 'rien n’a changé');
    },
    'Garder la carte volée : chacun relit sa version, la base garde la plus cachée' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($stolen, $resolvedFor): void {
        $game = $stolen($world, $check);
        $answer = $world->act($game, 0, ['type' => 'stealChoice', 'version' => 5, 'drop' => 1]);
        $check->same(200, $answer['status'], 'choix accepté');
        $thiefId = $game['players'][0];
        $common = ['playerId' => $thiefId, 'kept' => true, 'automatic' => false];
        $check->sameJson($common + ['dropped' => 'doubleSprint', 'stolen' => 'pitTrap'], $resolvedFor($world, $game, 0), 'le Voleur');
        $check->sameJson($common + ['dropped' => null, 'stolen' => 'pitTrap'], $resolvedFor($world, $game, 2), 'le volé');
        $check->sameJson($common + ['dropped' => null, 'stolen' => null], $resolvedFor($world, $game, 1), 'un autre joueur');
        $state = $answer['json']['game'];
        $check->same([['loadedDice', 'cursedRoll', 'forcePush', 'pitTrap'], null, 'roll'], [$state['hand'], $state['turn']['stealChoice'], $state['turn']['step']], 'main et tour');

        $row = $world->db->fetchOne("SELECT data, automatic FROM actions WHERE game_id = ? AND type = 'stealResolved'", [$game['id']]);
        $check->sameJson(['kept' => true, 'dropped' => null, 'stolen' => null, 'automatic' => false], json_decode($row['data'], true), 'colonne data');
        $check->same(false, $row['automatic'], 'demandé par le joueur');
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, ['type' => 'stealChoice', 'version' => 6, 'drop' => null]));
    },
    'Temps écoulé pendant le choix : « timedOut », puis la carte volée jetée' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($stolen, $resolvedFor): void {
        $game = $stolen($world, $check);
        $world->setDeadline($game['id'], -1);
        $events = $world->api->call('GET', "/games/{$game['id']}/state?since=5", $game['tokens'][2])['json']['events'];
        $check->same(['timedOut', 'stealResolved'], array_slice(array_column($events, 'type'), 0, 2), 'ordre');
        $common = ['playerId' => $game['players'][0], 'kept' => false, 'automatic' => true];
        $check->sameJson($common + ['dropped' => 'pitTrap', 'stolen' => 'pitTrap'], $resolvedFor($world, $game, 0), 'le Voleur');
        $check->sameJson($common + ['dropped' => null, 'stolen' => 'pitTrap'], $resolvedFor($world, $game, 2), 'le volé');
        $check->sameJson($common + ['dropped' => null, 'stolen' => null], $resolvedFor($world, $game, 1), 'un autre joueur');
        $row = $world->db->fetchOne("SELECT automatic FROM actions WHERE game_id = ? AND type = 'stealResolved'", [$game['id']]);
        $check->same(true, $row['automatic'], 'ligne automatique');
        $state = $world->state($game, 0);
        $check->same([$game['players'][1], null], [$state['turn']['playerId'], $state['turn']['stealChoice']], 'la main a passé');
    },
];
