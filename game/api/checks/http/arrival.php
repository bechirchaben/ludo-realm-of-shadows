<?php

// Arrivée dans le couloir : ce que la base enregistre et ce que l'API renvoie.
// Toutes les positions et toutes les faces sont vérifiées dans cases/arrival.php.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\HttpWorld;

/** Prépare une partie à 2 où le joueur 1 doit jouer cette face avec son personnage 0, puis la joue. */
$play = function (HttpWorld $world, int $progress, int $face): array {
    $game = $world->newStartedGame(2);
    $world->setPawns($game['players'][0], [$progress, 10, 60, 60]);
    $world->setFaceToPlay($game['id'], $face);

    return [$game, $world->act($game, 0, ['type' => 'move', 'version' => 3, 'pawn' => 0])];
};

return [
    'Entrée, recul et retour sur la même case sont enregistrés' => function (HttpWorld $world, Checker $check) use (
        $play,
    ): void {
        // Position, face, case finale, recul ?
        $cases = [[51, 4, 55, false], [51, 5, 52, true], [51, 6, 51, true], [54, 5, 49, true], [59, 6, 60, false]];
        foreach ($cases as $case) {
            [$from, $face, $to, $bounced] = $case;
            [$game, $answer] = $play($world, $from, $face);
            $label = "$from avec un $face";
            $check->same(200, $answer['status'], $label);

            // Relu par l'autre joueur : ce qui compte est ce que la base a gardé.
            $read = $world->api->call('GET', "/games/{$game['id']}/state?since=3", $game['tokens'][1])['json'];
            $check->same(4, $read['game']['version'], "$label : version");
            $check->same($to, $read['game']['players'][0]['pawns'][0]['progress'], "$label : position");
            // Sans 6, la main passe : l'autre joueur pioche aussitôt.
            $types = $face === 6 ? ['moved'] : ['moved', 'cardDrawn'];
            $check->same($types, array_column($read['events'], 'type'), "$label : événements");
            $event = $read['events'][0];
            $check->same(
                [$from, $to, $bounced, $to === 60],
                [$event['from'], $event['to'], $event['bounced'], $event['arrived']],
                "$label : événement",
            );
            $next = $game['players'][$face === 6 ? 0 : 1];
            $check->same([$next, 'roll'], [$read['game']['turn']['playerId'], $read['game']['turn']['step']], 'tour');
        }
    },
    'Mauvaise face dans le couloir : 422, avec la face attendue' => function (
        HttpWorld $world,
        Checker $check,
    ) use ($play): void {
        $messages = [
            56 => 'Il faut un 3 pour avancer à la case 3.',
            59 => 'Il faut un 6 pour arriver à la case 6.',
        ];
        foreach ($messages as $progress => $message) {
            [$game, $answer] = $play($world, $progress, 5);
            $world->expectError(422, 'ILLEGAL_MOVE', $answer);
            $check->same($message, $answer['json']['error']['message'], 'message');
            $state = $world->state($game);
            $check->same([3, [1]], [$state['version'], array_column($state['turn']['moves'], 'pawn')], 'rien n’a changé');
        }
    },
];
