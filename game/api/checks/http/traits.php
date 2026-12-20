<?php

// Traits des héros, blocage et relance : ce que l'API annonce et ce que la base
// garde. Toutes les situations sont vérifiées sans serveur, dans cases/.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Partie à 2 (places 1 et 3) où le joueur 0 doit jouer cette face. Version 3. */
$prepare = function (HttpWorld $world, array $mine, array $theirs, int $face): array {
    $game = $world->newStartedGame(2);
    $world->setPawns($game['players'][0], $mine);
    $world->setPawns($game['players'][1], $theirs);
    $world->setFaceToPlay($game['id'], $face);

    return $game;
};

$move = fn (HttpWorld $world, array $game, int $pawn): array => $world->act(
    $game,
    0,
    ['type' => 'move', 'version' => 3, 'pawn' => $pawn],
);

return [
    'Trot, capture et relance : annoncés, joués, puis relus par l’autre' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $move): void {
        // Le Cheval part de 30 avec un 3 : case 34. Place 3 : 28 + 6 = case 34.
        $game = $prepare($world, [30, null, 60, 60], [6, null, null, null], 3);
        $victim = ['playerId' => $game['players'][1], 'pawn' => 0];
        $turn = $world->state($game)['turn'];
        $check->same([
            ['pawn' => 0, 'to' => 34, 'bounced' => false, 'trot' => true, 'shadow' => false, 'jump' => false, 'captured' => [$victim]],
        ], $turn['moves'], 'déplacements permis');

        $check->same(200, $move($world, $game, 0)['status'], 'déplacement');
        $path = "/games/{$game['id']}/state?since=3";
        $read = $world->api->call('GET', $path, $game['tokens'][1])['json'];
        $check->sameJson([
            'arrived' => false, 'bounced' => false, 'captured' => [$victim], 'extraRoll' => true, 'from' => 30,
            'jump' => false, 'pawn' => 0, 'playerId' => $game['players'][0], 'resisted' => [], 'shadow' => false, 'to' => 34,
            'trot' => true, 'type' => 'moved', 'version' => 4,
        ], $read['events'][0], 'événement');
        $next = $read['game']['turn'];
        $check->same([$game['players'][0], 'roll', []], [$next['playerId'], $next['step'], $next['moves']], 'relance');
        $check->true($next['remainingMs'] <= $turn['remainingMs'], 'même minuteur');
        $check->same(null, $read['game']['players'][1]['pawns'][0]['progress'], 'personnage capturé');
    },
    'Chevalier attaqué sans 6 : deux joueurs sur la même case' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $move): void {
        $game = $prepare($world, [60, 60, 32, 60], [null, 6, null, null], 2);
        $check->same([], $world->state($game)['turn']['moves'][0]['captured'], 'aucune capture annoncée');
        $answer = $move($world, $game, 2)['json'];
        $knight = ['playerId' => $game['players'][1], 'pawn' => 1];
        $event = $answer['events'][0];
        $actual = [$event['captured'], $event['resisted'], $event['extraRoll']];
        $check->sameJson([[], [$knight], false], $actual, 'événement');
        $positions = [
            $answer['game']['players'][0]['pawns'][2]['progress'],
            $answer['game']['players'][1]['pawns'][1]['progress'],
        ];
        $check->same([34, 6], $positions, 'positions');
        $check->same($game['players'][1], $answer['game']['turn']['playerId'], 'la main passe');
    },
    'Blocage et case pleine : 422 avec la raison, rien ne change' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare, $move): void {
        $onPath = "Un blocage adverse est sur le trajet : on ne peut ni le traverser, ni s'y arrêter.";
        $onStart = 'Un blocage adverse est sur votre case de départ : aucun personnage ne peut sortir.';
        $third = "Deux de vos personnages sont déjà sur cette case : un troisième ne peut pas s'y arrêter.";
        // Place 3 : 28 + 6 = case 34, 28 + 28 = case 0. Le personnage 3 peut toujours jouer.
        $cases = [
            [[60, 60, 32, 1], [6, 6, null, null], 4, $onPath],
            [[60, 60, null, 1], [28, 28, null, null], 6, $onStart],
            [[34, 34, 32, 1], [null, null, null, null], 2, $third],
            // Partie ancienne : trois personnages sur une case.
            [[60, 60, 32, 1], [6, 6, 6, null], 2, $onPath],
        ];
        foreach ($cases as [$mine, $theirs, $face, $message]) {
            $game = $prepare($world, $mine, $theirs, $face);
            $answer = $move($world, $game, 2);
            $world->expectError(422, 'ILLEGAL_MOVE', $answer);
            $check->same($message, $answer['json']['error']['message'], 'message');
            $state = $world->state($game);
            $check->same([3, 'move'], [$state['version'], $state['turn']['step']], 'rien ne change');
            $check->true(!in_array(2, array_column($state['turn']['moves'], 'pawn'), true), 'pas proposé');
            $check->same(200, $move($world, $game, 3)['status'], 'un autre personnage peut jouer');
        }
    },
    'Partie enregistrée avant les traits : sans déplacement possible, le minuteur fait passer la main' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($prepare): void {
        // Une face attendait un choix, mais un blocage interdit maintenant tout déplacement.
        $game = $prepare($world, [60, 60, 32, 60], [6, 6, null, null], 4);
        $check->same([], $world->state($game)['turn']['moves'], 'aucun déplacement');
        $world->setDeadline($game['id'], -1);
        $turn = $world->state($game)['turn'];
        $check->same([$game['players'][1], 'roll'], [$turn['playerId'], $turn['step']], 'la main passe');
    },
];
