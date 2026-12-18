<?php

// Données reçues pour l'action « card » (et le Vol à la tire de l'action « power »).

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Http\ActionInput;
use Ludo\Rules\Cards\Card;
use Ludo\Rules\Powers\Power;

return [
    'Action « card » valide acceptée, avec les champs de chaque carte' => function (Checker $check): void {
        $loaded = ActionInput::fromBody(['type' => 'card', 'version' => 4, 'card' => 'loadedDice', 'face' => 6]);
        $check->same([Card::LoadedDice, 6, null], [$loaded->card, $loaded->face, $loaded->target], 'Dé pipé');
        $sprint = ActionInput::fromBody(['type' => 'card', 'version' => 4, 'card' => 'doubleSprint']);
        $check->same([Card::DoubleSprint, null, null], [$sprint->card, $sprint->face, $sprint->target], 'Sprint double');
        $curse = ActionInput::fromBody(['type' => 'card', 'version' => 4, 'card' => 'cursedRoll', 'target' => ['playerId' => 5]]);
        $check->same([Card::CursedRoll, ['playerId' => 5]], [$curse->card, $curse->target], 'Lancer maudit');
        $push = ['type' => 'card', 'version' => 4, 'card' => 'forcePush', 'target' => ['pawn' => 2, 'playerId' => 5]];
        $check->same(['pawn' => 2, 'playerId' => 5], ActionInput::fromBody($push)->target, 'Poussée de force');
        // Une face hors de 1 à 6 est un entier valide : c'est la règle qui la refuse (ILLEGAL_CARD).
        $check->same(7, ActionInput::fromBody(['type' => 'card', 'version' => 4, 'card' => 'loadedDice', 'face' => 7])->face, 'face 7');
    },
    'Action « card » invalide refusée, avec les champs en cause' => function (Checker $check): void {
        $cases = [
            [['card' => 'loadedDice'], ['face']],
            [['card' => 'loadedDice', 'face' => '6'], ['face']],
            [['card' => 'loadedDice', 'face' => 6.5], ['face']],
            [['card' => 'loadedDice', 'face' => null], ['face']],
            [['card' => 'loadedDice', 'face' => 6, 'target' => ['playerId' => 5]], ['target']],
            [['card' => 'doubleSprint', 'face' => 6], ['face']],
            [['card' => 'cursedRoll'], ['target']],
            [['card' => 'cursedRoll', 'target' => ['playerId' => 5, 'pawn' => 0]], ['target']],
            [['card' => 'cursedRoll', 'target' => ['playerId' => '5']], ['target']],
            [['card' => 'forcePush', 'target' => ['playerId' => 5]], ['target']],
            [['card' => 'forcePush', 'target' => ['playerId' => 5, 'pawn' => 4]], ['target']],
            [['card' => 'forcePush', 'target' => ['playerId' => 5, 'pawn' => 0], 'face' => 1], ['face']],
            [['card' => 'joker'], ['card']],
            [['card' => 'LoadedDice', 'face' => 6], ['card']],
            [['card' => null], ['card']],
            [[], ['card']],
            [['card' => 'joker', 'pawn' => 0], ['pawn', 'card']],
        ];

        foreach ($cases as [$fields, $invalid]) {
            $body = ['type' => 'card', 'version' => 1] + $fields;
            $check->refused('INVALID_ACTION', fn () => ActionInput::fromBody($body), $invalid);
        }

        $check->refused('INVALID_ACTION', fn () => ActionInput::fromBody(['type' => 'roll', 'version' => 1, 'card' => 'loadedDice']), ['card']);
    },
    'Vol à la tire : pouvoir « steal » accepté' => function (Checker $check): void {
        $body = ['type' => 'power', 'version' => 4, 'power' => 'steal', 'pawn' => 3, 'target' => ['playerId' => 5, 'pawn' => 1]];
        $check->same(Power::Steal, ActionInput::fromBody($body)->power, 'pouvoir');
    },
];
