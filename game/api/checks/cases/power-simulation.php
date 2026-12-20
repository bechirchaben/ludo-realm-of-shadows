<?php

// Parties complètes jouées au hasard AVEC les pouvoirs : Coup de bouclier, Échange
// et Vol à la tire choisis au hasard parmi ceux proposés, demandes de pouvoir au hasard
// (souvent illégales), Saut du Cheval quand il est proposé, et la nuit le Coup de
// bouclier à l'aveugle. Les pouvoirs sont recalculés à part (PowerInvariants), les
// déplacements aussi (GameInvariants), la nuit (NightInvariants, RoundModel), la
// recharge (CooldownModel) et le Vol à la main pleine avec son choix (StealInvariants).
//
// Un Échange peut laisser deux camps sur une case non protégée (il ne capture
// personne) : cette règle n'est donc vérifiée ici qu'à l'arrivée d'un déplacement.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\CooldownModel;
use Ludo\Checks\GameInvariants;
use Ludo\Checks\NightInvariants;
use Ludo\Checks\PowerInvariants;
use Ludo\Checks\RandomStarts;
use Ludo\Checks\RoundModel;
use Ludo\Checks\StealInvariants;
use Ludo\Checks\Table;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\RuleException;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 200; // pour chaque nombre de joueurs
$maxActions = 20_000;

/**
 * Joue ce pouvoir et vérifie tout ce qu'il a changé.
 *
 * @return array{int, int}|null [place, case] où une pile de plus de 2 est permise
 */
$playPower = function (Checker $check, PowerInvariants $powers, StealInvariants $steals, Table $table, array $request): ?array {
    [$power, $pawn, $targetSeat, $targetPawn] = $request;
    $before = $table->state;
    $seat = $before->turn->seat;
    [$to, $targetTo] = $powers->expectedResult($before, $power, $pawn, $targetSeat, $targetPawn);
    [$captured, $resisted] = $power === 'shieldBash'
        ? $powers->expectedEncounters($before, $targetSeat, $targetTo)
        : [[], []];

    $table->power($power, $pawn, $targetSeat, $targetPawn);
    $check->same([['powerUsed', $seat * 10]], [[$table->eventTypes()[0], $table->events[0]->playerId]], 'événement');
    $check->same(1, count($table->events), "un seul événement");
    $check->same([
        'power' => $power, 'pawn' => $pawn, 'target' => ['playerId' => $targetSeat * 10, 'pawn' => $targetPawn],
        'from' => $before->players[$seat]->pawns[$pawn], 'to' => $to,
        'targetFrom' => $before->players[$targetSeat]->pawns[$targetPawn], 'targetTo' => $targetTo,
        'captured' => $captured, 'resisted' => $resisted,
    ], $table->events[0]->data, 'données du pouvoir');

    // Positions : seuls changent les deux personnages et ceux qui sont capturés.
    $expected = array_map(fn ($player) => $player->pawns, $before->players);
    $expected[$seat][$pawn] = $to;
    $expected[$targetSeat][$targetPawn] = $targetTo;
    foreach ($captured as $victim) {
        $expected[intdiv($victim['playerId'], 10)][$victim['pawn']] = null;
    }
    $check->same($expected, array_map(fn ($player) => $player->pawns, $table->state->players), 'positions');

    // Vol : une carte de la main du volé passe à la fin de celle du Voleur (ou attend
    // son choix si sa main est pleine), et son nom n'est donné qu'à eux deux.
    if ($power === 'steal') {
        $steals->afterSteal($before, $table);
    }

    // Le tour ne change pas, sauf le pouvoir utilisé : pas de relance, même minuteur.
    $turn = $table->state->turn;
    $check->same(
        [$seat, 'roll', $before->turn->deadlineMs, $before->turn->sixesInARow, false, true],
        [$turn->seat, $turn->step->value, $turn->deadlineMs, $turn->sixesInARow, $turn->hasRolled, $turn->powerUsed],
        'tour après le pouvoir',
    );

    return $power === 'shieldBash' ? [$targetSeat, (14 * ($targetSeat - 1) + $targetTo) % 56] : null;
};

/** Demande de pouvoir tirée au hasard : [pouvoir, personnage, place visée, personnage visé]. */
$randomRequest = fn (Randomizer $random): array => [
    ['shieldBash', 'swap', 'steal'][$random->getInt(0, 2)],
    $random->getInt(0, 3),
    $random->getInt(1, 4),
    $random->getInt(0, 3),
];

/**
 * Choisit au hasard un pouvoir proposé et une de ses cibles. Le Coup de bouclier,
 * plus rarement possible que l'Échange, est préféré trois fois sur quatre. La nuit, à
 * l'aveugle : [pouvoir, personnage, null, null, côté].
 */
$proposedRequest = function (GameState $state, Randomizer $random): array {
    $options = $state->powers();
    $option = $options[$random->getInt(0, count($options) - 1)];
    if ($options[0]->power->value === 'shieldBash' && $random->getInt(1, 4) > 1) {
        $option = $options[0];
    }
    if ($option->blind) {
        return [$option->power->value, $option->pawn, null, null, ['ahead', 'behind'][$random->getInt(0, 1)]];
    }
    $target = $option->targets[$random->getInt(0, count($option->targets) - 1)];

    return [$option->power->value, $option->pawn, intdiv($target->playerId, 10), $target->pawn];
};

$cases = [];

foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
    $playerCount = count($seats);
    $cases["$gameCount parties avec des pouvoirs au hasard, à $playerCount joueurs"] = function (Checker $check) use (
        $gameCount,
        $maxActions,
        $seats,
        $playerCount,
        $playPower,
        $randomRequest,
        $proposedRequest,
    ): void {
        $moves = new GameInvariants($check);
        $powers = new PowerInvariants($check);
        $nights = new NightInvariants($check);
        $steals = new StealInvariants($check);
        $totals = [
            'shieldBash' => 0, 'swap' => 0, 'steal' => 0, 'échange entre alliés' => 0, 'captures par le bouclier' => 0,
            'armures contre le bouclier' => 0, 'piles de 3' => 0, 'sauts' => 0, 'demandes au hasard acceptées' => 0,
            'ILLEGAL_POWER' => 0, 'WRONG_STEP' => 0, "bouclier à l'aveugle touché" => 0, "bouclier à l'aveugle raté" => 0,
            "captures par le bouclier à l'aveugle" => 0, 'refus : recharge' => 0, 'vols à la main pleine' => 0,
            ...StealInvariants::CHOICES,
        ];

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            // Une partie sur deux part de l'écurie, l'autre d'un départ groupé.
            $table = new Table($seed % 2 === 0 ? RandomStarts::clustered($random, $seats) : [], $seats);
            $actions = 0;
            $rounds = new RoundModel($check);
            $cooldowns = new CooldownModel($check);

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");
                $before = $table->state;
                $turn = $before->turn;
                $powers->sameOptions($before);
                $allowedPile = null;
                $isWaiting = $turn->stealChoice !== null;
                $canUsePower = $turn->step->value === 'roll' && !$turn->hasRolled && !$isWaiting;

                // Trois fois sur quatre : avec la recharge, les pouvoirs sont plus rares.
                if ($canUsePower && $before->powers() !== [] && $random->getInt(1, 4) > 1) {
                    $request = $proposedRequest($before, $random);

                    if (isset($request[4])) {
                        $table->power(...$request);
                        $hit = $nights->blindBash($before, $table, $request[4], $powers);
                        $totals[$hit ? "bouclier à l'aveugle touché" : "bouclier à l'aveugle raté"]++;
                        $totals["captures par le bouclier à l'aveugle"] += count($table->events[0]->data['captured']);
                        $target = $table->events[0]->data['target'];
                        $pushedSeat = $target === null ? null : intdiv($target['playerId'], 10);
                        $pushedTo = $target === null ? 0 : $table->state->players[$pushedSeat]->pawns[$target['pawn']];
                        $allowedPile = $target === null ? null : [$pushedSeat, (14 * ($pushedSeat - 1) + $pushedTo) % 56];
                        $request = ['shieldBash', 1, $pushedSeat, null];
                    } else {
                        $allowedPile = $playPower($check, $powers, $steals, $table, $request);
                    }

                    $totals[$request[0]]++;
                    $totals['vols à la main pleine'] += (int) ($table->state->turn->stealChoice !== null);
                    $totals['échange entre alliés'] += (int) ($request[0] === 'swap' && $request[2] === $turn->seat);
                    $totals['captures par le bouclier'] += count($table->events[0]->data['captured']);
                    $totals['armures contre le bouclier'] += count($table->events[0]->data['resisted']);
                } elseif ($random->getInt(1, 15) === 1) {
                    // Demande au hasard : jouée si les règles la permettent, sinon refusée sans rien changer.
                    $request = $randomRequest($random);
                    $isLegal = $canUsePower && $powers->expectedResult($before, ...$request) !== null;

                    if ($isLegal) {
                        $allowedPile = $playPower($check, $powers, $steals, $table, $request);
                        $totals['demandes au hasard acceptées']++;
                    } else {
                        $code = !$canUsePower ? 'WRONG_STEP' : 'ILLEGAL_POWER';
                        $message = $table->refused($code, fn () => $table->power(...$request));
                        // Rien ne s'est passé : les événements de l'action précédente ne comptent plus.
                        $table->events = [];
                        $totals[$code]++;
                        $totals['refus : recharge'] += (int) str_starts_with($message, 'Pouvoir en recharge');
                    }
                } elseif ($isWaiting) {
                    $totals[$steals->playChoice($table, $random)]++;
                } elseif ($random->getInt(1, 50) === 1) {
                    $table->nowMs = $turn->deadlineMs;
                    $table->expire();
                } elseif ($turn->step->value === 'roll') {
                    $table->roll($random->getInt(1, 6));
                } else {
                    $movable = $table->movable();
                    $table->move($movable[$random->getInt(0, count($movable) - 1)]);
                    $moves->validMove($before, $table);
                    $totals['sauts'] += (int) $table->events[0]->data['jump'];
                }

                $powers->noPileGrows($before, $table->state, $allowedPile);
                $rounds->afterAction($before, $table);
                $cooldowns->afterAction($before, $table);
                $nights->events($before, $table);
                $moves->someoneCanMove($table->state);

                if ($allowedPile !== null) {
                    [$pileSeat, $pileSquare] = $allowedPile;
                    $totals['piles de 3'] += (int) (count($table->state->players[$pileSeat]->pawnsOnSquare($pileSquare)) >= 3);
                }

                foreach ($table->state->players as $player) {
                    $check->same([0, 1, 2, 3], array_keys($player->pawns), 'numéros des personnages');
                    foreach ($player->pawns as $progress) {
                        $check->true($progress === null || ($progress >= 0 && $progress <= 60), 'progress valide');
                    }
                }

                if ($table->state->status === GameStatus::Playing) {
                    $check->same($table->step() === 'move', $table->movable() !== [], 'choix possible pendant « move »');
                }
            }

            $ranks = $table->ranks();
            sort($ranks);
            $check->same(range(1, $playerCount), $ranks, "classement de la partie $seed");
        }

        echo '          ', json_encode($totals, JSON_UNESCAPED_UNICODE), PHP_EOL;

        // La simulation n'a de valeur que si elle passe par tous les cas. À deux, le
        // repoussé ne peut rencontrer que les personnages du joueur qui l'a repoussé,
        // dont le Chevalier n'est jamais sur la case d'arrivée : aucune armure.
        foreach ($totals as $name => $count) {
            $isImpossible = $playerCount === 2 && $name === 'armures contre le bouclier';
            $check->same(!$isImpossible, $count > 0, "au moins un cas « $name »");
        }
    };
}

return $cases;
