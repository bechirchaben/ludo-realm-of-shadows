<?php

// Données reçues : actions, noms et codes de partie.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Game\GameCode;
use Ludo\Http\ActionInput;
use Ludo\Http\LobbyInput;

return [
    'Actions valides acceptées' => function (Checker $check): void {
        $check->same('roll', ActionInput::fromBody(['type' => 'roll', 'version' => 4])->type, 'type');
        $move = ActionInput::fromBody(['pawn' => 0, 'version' => 4, 'type' => 'move']);
        $check->same([4, 0], [$move->version, $move->pawn], 'version et personnage');
    },
    'Actions invalides refusées, avec les champs en cause' => function (Checker $check): void {
        $cases = [
            [null, ['type']],
            [[], ['type']],
            [['type' => 'cheat', 'version' => 1], ['type']],
            [['type' => ['roll'], 'version' => 1], ['type']],
            [['type' => 'roll'], ['version']],
            [['type' => 'roll', 'version' => '41'], ['version']],
            [['type' => 'roll', 'version' => 41.5], ['version']],
            [['type' => 'roll', 'version' => -1], ['version']],
            [['type' => 'roll', 'version' => 1, 'face' => 6], ['face']],
            [['type' => 'roll', 'version' => 1, 'pawn' => 0], ['pawn']],
            [['type' => 'move', 'version' => 1], ['pawn']],
            [['type' => 'move', 'version' => 1, 'pawn' => 4], ['pawn']],
            [['type' => 'move', 'version' => 1, 'pawn' => -1], ['pawn']],
            [['type' => 'move', 'version' => 1, 'pawn' => '0'], ['pawn']],
            [['type' => 'move', 'version' => null, 'pawn' => null, 'x' => 1], ['x', 'version', 'pawn']],
        ];
        foreach ($cases as [$body, $fields]) {
            $check->refused('INVALID_ACTION', fn () => ActionInput::fromBody($body), $fields);
        }
    },
    'Noms acceptés, espaces retirés autour' => function (Checker $check): void {
        $check->same('Zoé', LobbyInput::name(['name' => "  Zoé \u{00A0}"]), 'nom');
        $check->same(str_repeat('é', 20), LobbyInput::name(['name' => str_repeat('é', 20)]), '20 lettres accentuées');
    },
    'Noms refusés' => function (Checker $check): void {
        $tooLong = str_repeat('a', 21);
        $invisible = "\u{200B}\u{200B}\u{200B}";
        foreach ([null, 12, ['Bob'], '', ' a ', $tooLong, "Bo\nb", "\tBob", "Bob\u{0000}", $invisible] as $name) {
            $check->refused('INVALID_REQUEST', fn () => LobbyInput::name(['name' => $name]), ['name']);
        }
        $check->refused('INVALID_REQUEST', fn () => LobbyInput::name(null), ['name']);
        $check->refused('INVALID_REQUEST', fn () => LobbyInput::name(['name' => 'Bob', 'seat' => 1]), ['seat']);
    },
    'Noms invisibles ou accents combinants refusés' => function (Checker $check): void {
        foreach (["\u{115F}", "\u{1160}", "\u{3164}", "\u{FFA0}", "\u{2800}"] as $blank) {
            foreach ([$blank . $blank, "Bob$blank"] as $name) {
                $check->refused('INVALID_REQUEST', fn () => LobbyInput::name(['name' => $name]), ['name']);
            }
        }
        // « Zoé » écrit avec un e suivi d'un accent : identique à l'œil au « Zoé » normal.
        $check->refused('INVALID_REQUEST', fn () => LobbyInput::name(['name' => "Zoe\u{0301}"]), ['name']);
        $check->same("Zo\u{00E9}", LobbyInput::name(['name' => "Zo\u{00E9}"]), 'accent en un seul caractère');
    },
    'Codes de partie' => function (Checker $check): void {
        $check->same('K7M2QX', GameCode::normalize('k7m2qx'), 'minuscules');
        foreach (['K7M2Q', 'K7M2QXX', 'K7M2Q0', 'K7M2QI', 'K7M2Q ', 123456, null] as $code) {
            $check->same(null, GameCode::normalize($code), 'code refusé');
        }
        for ($i = 0; $i < 200; $i++) {
            $code = GameCode::generate();
            $check->same($code, GameCode::normalize($code), 'code tiré');
        }
        $check->refused('INVALID_REQUEST', fn () => LobbyInput::codeAndName([]), ['code', 'name']);
    },
];
