<?php

// Cartes Jour par l'API : main secrète, action « card », Vol à la tire, événements
// filtrés selon le joueur qui lit, erreurs dans l'ordre du contrat. Toutes les
// règles sont vérifiées sans serveur, dans cases/cards-*.php.
// Partie à 2 : le joueur 0 (place 1) a la main ; version 3 après le lancement.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Remplace la main d'un joueur dans la base (noms de cartes). */
$setHand = fn (HttpWorld $world, int $playerId, array $cards) => $world->db->run(
    'UPDATE players SET hand = ?::jsonb WHERE id = ?',
    [json_encode($cards), $playerId],
);

/** Main d'un joueur, lue directement dans la base. */
$handInBase = fn (HttpWorld $world, int $playerId): array => json_decode(
    $world->db->fetchOne('SELECT hand FROM players WHERE id = ?', [$playerId])['hand'],
    true,
);

/** Réponse de GET state?since=… pour ce joueur. */
$since = fn (HttpWorld $world, array $game, int $player, int $version): array => $world->api->call(
    'GET',
    "/games/{$game['id']}/state?since=$version",
    $game['tokens'][$player],
)['json'];

/** Tous les noms de champs d'une réponse, à toute profondeur. */
$allKeys = function (array $data) use (&$allKeys): array {
    $keys = [];

    foreach ($data as $key => $value) {
        $keys[] = (string) $key;
        array_push($keys, ...(is_array($value) ? $allKeys($value) : []));
    }

    return $keys;
};

/** Événements de ce type dans une liste reçue. */
$ofType = fn (array $events, string $type): array => array_values(array_filter($events, fn ($e) => $e['type'] === $type));

return [
    'Lancement : chacun voit sa main, le nombre de cartes des autres, jamais le paquet' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($handInBase, $since, $allKeys, $ofType): void {
        $game = $world->newStartedGame(3);

        foreach ([0, 1, 2] as $player) {
            $answer = $since($world, $game, $player, 3);
            $state = $answer['game'];
            $me = $game['players'][$player];
            $check->same($handInBase($world, $me), $state['hand'], "main du joueur $player");
            $check->same([3, 2, 2], array_column($state['players'], 'handCount'), 'nombre de cartes de chacun');
            $check->same([false, false, false], array_column($state['players'], 'cursed'), 'personne n’est maudit');
            $check->same(['remaining' => 8, 'discarded' => 0], $state['deck'], 'paquet compté');
            // Joueur actif : une entrée par sorte de carte, sauf la Poussée de force (personne
            // sur le circuit). Les autres : rien, pour ne rien révéler de leur main.
            $playable = $player === 0 ? array_values(array_unique(array_diff($state['hand'], ['forcePush']))) : [];
            $check->same($playable, array_column($state['turn']['cards'], 'card'), 'cartes jouables');
            $check->same(
                [false, null, false, false],
                [$state['turn']['cardPlayed'], $state['turn']['loadedFace'], $state['turn']['bonus'], $state['turn']['sprintPending']],
                'tour',
            );

            // Les cartes piochées : leur nom pour celui qui les reçoit, null pour les autres.
            $mine = [];
            foreach ($ofType($answer['events'], 'cardDrawn') as $event) {
                $isMine = $event['playerId'] === $me;
                $check->same($isMine, $event['cards'] !== null, 'cartes piochées visibles par leur seul destinataire');
                array_push($mine, ...($isMine ? $event['cards'] : []));
            }
            $check->same($state['hand'], $mine, 'cartes piochées = main');
            $check->same(['type', 'version', 'playerId'], array_keys($answer['events'][0]), 'lancement sans ordre du paquet');
            $hidden = array_intersect(['replay', 'readers', 'secret', 'fields'], $allKeys($answer));
            $check->same([], array_values($hidden), 'aucune donnée cachée envoyée');
        }
    },
    'Action « card » : Dé pipé visible de tous, puis lancer pipé' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $since): void {
        $game = $world->newStartedGame(2);
        $setHand($world, $game['players'][0], ['loadedDice', 'forcePush']);
        $check->same([['card' => 'loadedDice', 'faces' => [1, 2, 3, 4, 5, 6]]], $world->state($game)['turn']['cards'], 'cartes proposées');

        $answer = $world->act($game, 0, ['type' => 'card', 'version' => 3, 'card' => 'loadedDice', 'face' => 6]);
        $check->same(200, $answer['status'], 'carte acceptée');
        $expected = ['type' => 'cardPlayed', 'version' => 4, 'playerId' => $game['players'][0], 'card' => 'loadedDice', 'face' => 6];
        $check->sameJson([$expected], $answer['json']['events'], 'événement');
        $state = $answer['json']['game'];
        $check->same(
            [true, 6, [], 'roll', ['forcePush'], 1],
            [$state['turn']['cardPlayed'], $state['turn']['loadedFace'], $state['turn']['cards'], $state['turn']['step'], $state['hand'], $state['deck']['discarded']],
            'état après la carte',
        );
        $check->sameJson([$expected], $since($world, $game, 1, 3)['events'], 'relu par l’autre joueur');

        $rolled = $world->act($game, 0, ['type' => 'roll', 'version' => 4])['json']['events'][0];
        $check->same([6, true, false, 0, false], [$rolled['face'], $rolled['loaded'], $rolled['cursed'], $rolled['sixesInARow'], $rolled['extraRoll']], 'lancer pipé');
    },
    'Dé pipé 3 : le Cheval ne trotte pas, même entre deux demandes' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand): void {
        // Seul le Cheval (en 10) peut jouer : les trois autres sont arrivés.
        $game = $world->newStartedGame(2);
        $world->setPawns($game['players'][0], [10, 60, 60, 60]);
        $setHand($world, $game['players'][0], ['loadedDice']);
        $faceLoaded = fn (): bool => $world->db->fetchOne(
            'SELECT turn_face_loaded FROM games WHERE id = ?',
            [$game['id']],
        )['turn_face_loaded'];

        $card = ['type' => 'card', 'version' => 3, 'card' => 'loadedDice', 'face' => 3];
        $check->same(200, $world->act($game, 0, $card)['status'], 'carte');
        $check->same(false, $faceLoaded(), 'avant le lancer : rien de retenu');
        $rolled = $world->act($game, 0, ['type' => 'roll', 'version' => 4])['json'];
        $check->same([3, true], [$rolled['events'][0]['face'], $rolled['events'][0]['loaded']], 'lancer pipé');
        $check->same(true, $faceLoaded(), 'la base retient que la face est pipée');
        // Aperçu relu par une nouvelle demande : l'état vient donc de la base.
        $preview = array_map(fn ($m) => [$m['to'], $m['trot']], $world->state($game)['turn']['moves']);
        $check->same([[13, false]], $preview, 'aperçu sans trot');

        $moved = $world->act($game, 0, ['type' => 'move', 'version' => 5, 'pawn' => 0])['json']['events'][0];
        $check->same([13, false], [$moved['to'], $moved['trot']], 'déplacement sans trot');
        $check->same(false, $faceLoaded(), 'tour suivant : rien de retenu');
    },
    'Vol à la tire : la carte volée n’est montrée qu’au Voleur et au volé' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $handInBase, $since): void {
        // Joueur 0 (place 1) : Voleur en 10. Joueur 2 (place 3) : Cheval en 40 = case 12.
        $game = $world->newStartedGame(3);
        [$thief, $other, $victim] = $game['players'];
        $world->setPawns($thief, [null, null, null, 10]);
        $world->setPawns($victim, [40, null, null, null]);
        $setHand($world, $thief, []);
        $setHand($world, $other, ['forcePush']);
        $setHand($world, $victim, ['cursedRoll', 'doubleSprint']);
        $check->same([['power' => 'steal', 'pawn' => 3, 'targets' => [
            ['playerId' => $victim, 'pawn' => 0, 'to' => 10, 'targetTo' => 40, 'captured' => [], 'resisted' => []],
        ]]], $world->state($game)['turn']['powers'], 'pouvoirs proposés');

        $body = ['type' => 'power', 'version' => 4, 'power' => 'steal', 'pawn' => 3, 'target' => ['playerId' => $victim, 'pawn' => 0]];
        $answer = $world->act($game, 0, $body);
        $check->same(200, $answer['status'], 'vol accepté');
        $stolen = $answer['json']['events'][0]['stolen'];
        $check->true(in_array($stolen, ['cursedRoll', 'doubleSprint'], true), 'le Voleur voit la carte');
        $check->same([[$stolen], [$stolen]], [$answer['json']['game']['hand'], $handInBase($world, $thief)], 'main du Voleur');
        $check->same($stolen, $since($world, $game, 2, 4)['events'][0]['stolen'], 'le volé voit la carte');
        $read = $since($world, $game, 1, 4);
        $check->same(null, $read['events'][0]['stolen'], 'le troisième joueur ne la voit pas');
        $check->same([1, 1, 1], array_column($read['game']['players'], 'handCount'), 'nombres de cartes');
        $check->same(['forcePush'], $read['game']['hand'], 'sa propre main seulement');
    },
    'Erreurs de l’action « card », dans l’ordre du contrat' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand): void {
        $game = $world->newStartedGame(2);
        $opponent = $game['players'][1];
        $setHand($world, $game['players'][0], ['loadedDice', 'doubleSprint']);
        $card = fn (array $fields, int $version = 3): array => ['type' => 'card', 'version' => $version] + $fields;

        foreach ([
            [['card' => 'loadedDice'], ['face']],
            [['card' => 'loadedDice', 'face' => '6'], ['face']],
            [['card' => 'loadedDice', 'face' => 6.5], ['face']],
            [['card' => 'doubleSprint', 'face' => 2], ['face']],
            [['card' => 'joker'], ['card']],
            [['card' => 'joker', 'pawn' => 0], ['pawn', 'card']],
            [['card' => 'cursedRoll', 'target' => ['playerId' => $opponent, 'pawn' => 0]], ['target']],
            [['card' => 'forcePush', 'target' => ['playerId' => $opponent]], ['target']],
            [['card' => 'forcePush', 'target' => ['playerId' => $opponent, 'pawn' => 4]], ['target']],
            [['card' => 'forcePush'], ['target']],
        ] as [$fields, $invalid]) {
            $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $card($fields)), ['fields' => $invalid]);
            // Corps invalide d'abord, même quand ce n'est pas son tour.
            $world->expectError(422, 'INVALID_ACTION', $world->act($game, 1, $card($fields)));
        }

        // Envoyé tel quel : json_encode écrirait 6.0 comme 6.
        $raw = '{"type":"card","version":3,"card":"loadedDice","face":6.0}';
        $world->expectError(422, 'INVALID_ACTION', $world->act($game, 0, $raw), ['fields' => ['face']]);

        $valid = $card(['card' => 'loadedDice', 'face' => 2]);
        $world->expectError(403, 'NOT_YOUR_TURN', $world->act($game, 1, $valid));
        $world->expectError(409, 'STALE_VERSION', $world->act($game, 0, $card(['card' => 'loadedDice', 'face' => 2], 2)), ['currentVersion' => 3]);
        $world->expectError(422, 'ILLEGAL_CARD', $world->act($game, 0, $card(['card' => 'loadedDice', 'face' => 7])));
        $world->expectError(422, 'ILLEGAL_CARD', $world->act($game, 0, $card(['card' => 'cursedRoll', 'target' => ['playerId' => $opponent]])));
        $world->expectError(422, 'ILLEGAL_CARD', $world->act($game, 0, $card(['card' => 'forcePush', 'target' => ['playerId' => 999999, 'pawn' => 0]])));

        $world->setTurnFlags($game['id'], true);
        $world->expectError(422, 'WRONG_STEP', $world->act($game, 0, $valid));
        $world->setTurnFlags($game['id'], false);
        $check->same([3, 0], [$world->state($game)['version'], $world->countEvents($game['id'], 'cardPlayed')], 'rien n’a changé');

        $check->same(200, $world->act($game, 0, $valid)['status'], 'première carte');
        $answer = $world->act($game, 0, $card(['card' => 'doubleSprint'], 4));
        $world->expectError(422, 'ILLEGAL_CARD', $answer);
        $check->same('Vous avez déjà joué une carte pendant ce tour.', $answer['json']['error']['message'], 'message');
    },
    'Sprint double puis temps écoulé : tour en plus, avec la pioche' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $since): void {
        $game = $world->newStartedGame(2);
        [$first, $second] = $game['players'];
        $setHand($world, $first, ['doubleSprint']);
        $answer = $world->act($game, 0, ['type' => 'card', 'version' => 3, 'card' => 'doubleSprint']);
        $check->same(true, $answer['json']['game']['turn']['sprintPending'], 'Sprint en attente');

        $world->setDeadline($game['id'], -1);
        $read = $since($world, $game, 1, 4);
        $check->same(
            [['timedOut', $first], ['bonusTurn', $first], ['cardDrawn', $first]],
            array_map(fn ($e) => [$e['type'], $e['playerId']], $read['events']),
            'événements',
        );
        $check->same([null, 'turn'], [$read['events'][2]['cards'], $read['events'][2]['reason']], 'pioche cachée à l’autre');
        $turn = $read['game']['turn'];
        $check->same([$first, true, false], [$turn['playerId'], $turn['bonus'], $turn['sprintPending']], 'tour en plus');
        $check->true($turn['remainingMs'] > 55_000, 'minuteur neuf');
        $rows = $world->db->fetchAll(
            "SELECT type, automatic FROM actions WHERE game_id = ? AND type IN ('bonusTurn', 'cardDrawn') AND version = 5",
            [$game['id']],
        );
        $check->same([true, true], array_column($rows, 'automatic'), 'le serveur agit seul');
        $check->same(1, count($since($world, $game, 0, 4)['events'][2]['cards']), 'le joueur voit sa carte');
        $check->same(false, $second === $turn['playerId'], 'l’autre attend');
    },
    'Lancer maudit : visible de tous, puis lancer divisé' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand): void {
        $game = $world->newStartedGame(2);
        $setHand($world, $game['players'][0], ['cursedRoll']);
        $body = ['type' => 'card', 'version' => 3, 'card' => 'cursedRoll', 'target' => ['playerId' => $game['players'][1]]];
        $check->same(200, $world->act($game, 0, $body)['status'], 'carte acceptée');
        $check->same([false, true], array_column($world->state($game, 1)['players'], 'cursed'), 'maudit, vu par lui');

        $world->setDeadline($game['id'], -1);
        $version = $world->state($game, 1)['version'];
        $rolled = $world->act($game, 1, ['type' => 'roll', 'version' => $version])['json'];
        $check->same(true, $rolled['events'][0]['cursed'], 'lancer maudit');
        $check->true($rolled['events'][0]['face'] <= 3, 'face divisée');
        $check->same([false, false], array_column($rolled['game']['players'], 'cursed'), 'malédiction utilisée');
    },
    'Partie lancée avant les cartes : la défausse est mélangée à la première pioche' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand, $since): void {
        // Comme après la migration : mains vides, les 11 cartes dans la défausse.
        $game = $world->newStartedGame(2);
        $all = ['loadedDice', 'loadedDice', 'loadedDice', 'doubleSprint', 'doubleSprint', 'cursedRoll', 'cursedRoll', 'cursedRoll', 'forcePush', 'forcePush', 'forcePush'];
        $world->db->run("UPDATE games SET deck = '[]', discard = ?::jsonb WHERE id = ?", [json_encode($all), $game['id']]);
        $setHand($world, $game['players'][0], []);
        $setHand($world, $game['players'][1], []);
        $check->same(['remaining' => 0, 'discarded' => 11], $world->state($game)['deck'], 'paquet');

        $world->setDeadline($game['id'], -1);
        $read = $since($world, $game, 1, 3);
        $check->same(['timedOut', 'deckShuffled', 'cardDrawn'], array_column($read['events'], 'type'), 'événements');
        $check->same([$game['players'][1], 11], [$read['events'][1]['playerId'], $read['events'][1]['count']], 'mélange');
        $check->same(['remaining' => 10, 'discarded' => 0], $read['game']['deck'], 'paquet refait');
        $check->same(1, count($read['game']['hand']), 'première carte');
    },
    'Quitter la partie : sa main va à la défausse' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($setHand): void {
        $game = $world->newStartedGame(3);
        $setHand($world, $game['players'][1], ['forcePush', 'loadedDice']);
        $before = $world->state($game)['deck']['discarded'];
        $check->same(204, $world->leave($game, 1)['status'], 'départ');
        $state = $world->state($game);
        $check->same([$before + 2, 0], [$state['deck']['discarded'], $state['players'][1]['handCount']], 'défausse');
    },
];
