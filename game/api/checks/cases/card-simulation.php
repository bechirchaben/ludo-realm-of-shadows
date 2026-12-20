<?php

// Parties complètes jouées au hasard AVEC les cartes Jour, les pièges, les
// pouvoirs et les nuits : cartes et pouvoirs choisis parmi ceux proposés, demandes de carte au
// hasard (souvent illégales). Les cartes proposées sont recalculées à part
// (CardInvariants), comme les pièges (TrapInvariants), les pouvoirs
// (PowerInvariants) et les déplacements (GameInvariants). À chaque action, la vue
// de chaque joueur est comparée à celle qu'il aurait sans les pièges des autres et,
// la nuit, avec les personnages adverses ailleurs (NightInvariants) ; les tours
// complets sont recomptés à part (RoundModel), comme la recharge des pouvoirs
// (CooldownModel) ; le Vol à la main pleine et son choix sont vérifiés (StealInvariants).

declare(strict_types=1);

use Ludo\Checks\CardInvariants;
use Ludo\Checks\CardRequests;
use Ludo\Checks\Checker;
use Ludo\Checks\BoardModel;
use Ludo\Checks\CooldownModel;
use Ludo\Checks\GameInvariants;
use Ludo\Checks\NightInvariants;
use Ludo\Checks\PowerInvariants;
use Ludo\Checks\RandomStarts;
use Ludo\Checks\RoundModel;
use Ludo\Checks\StealInvariants;
use Ludo\Checks\Table;
use Ludo\Checks\TrapInvariants;
use Ludo\Rules\GameStatus;
use Ludo\Rules\RuleException;
use Ludo\Rules\Traps\TrapPlacement;
use Random\Engine\Mt19937;
use Random\Randomizer;

$gameCount = 150; // pour chaque nombre de joueurs
$maxActions = 20_000;

$cases = [];

foreach ([[1, 3], [1, 2, 3], [1, 2, 3, 4]] as $seats) {
    $playerCount = count($seats);
    $cases["$gameCount parties avec des cartes au hasard, à $playerCount joueurs"] = function (Checker $check) use (
        $gameCount,
        $maxActions,
        $seats,
        $playerCount,
    ): void {
        $moves = new GameInvariants($check);
        $powers = new PowerInvariants($check);
        $cards = new CardInvariants($check);
        $traps = new TrapInvariants($check);
        $requests = new CardRequests($check, $powers);
        $nights = new NightInvariants($check);
        $steals = new StealInvariants($check);
        $totals = [
            'loadedDice' => 0, 'doubleSprint' => 0, 'cursedRoll' => 0, 'forcePush' => 0, 'steal' => 0,
            'pitTrap' => 0, 'spikeTrap' => 0, 'Fosses déclenchées' => 0, 'Pics déclenchés' => 0,
            'tours sautés' => 0, 'pose refusée (piège caché)' => 0, 'Voleur sur un piège' => 0,
            'Dé pipé 6' => 0, 'Cheval pipé à 1, 3 ou 5' => 0,
            'lancers maudits' => 0, 'maudit : 6 devient 3' => 0, 'tours en plus' => 0,
            'défausse mélangée' => 0, 'captures par la Poussée' => 0, 'cartes après une capture' => 0,
            'pioche sautée (main pleine)' => 0, 'pioche impossible (rien à piocher)' => 0,
            'demandes au hasard acceptées' => 0, 'ILLEGAL_CARD' => 0, 'WRONG_STEP' => 0,
            'nuits' => 0, 'captures surprises' => 0, 'Voleur +2' => 0, 'blocages traversés la nuit' => 0,
            "bouclier à l'aveugle touché" => 0, "bouclier à l'aveugle raté" => 0, 'pièges posés la nuit' => 0,
            'vols à la main pleine' => 0, ...StealInvariants::CHOICES,
        ];

        for ($seed = 1; $seed <= $gameCount; $seed++) {
            $random = new Randomizer(new Mt19937($seed));
            $table = new Table($seed % 2 === 0 ? RandomStarts::clustered($random, $seats) : [], $seats, $seed);
            $cards->cardsKept($table->state);
            $actions = 0;
            $faceLoaded = false;
            $rounds = new RoundModel($check);
            $cooldowns = new CooldownModel($check);

            while ($table->state->status === GameStatus::Playing) {
                $check->true(++$actions < $maxActions, "la partie $seed se termine");
                $before = $table->state;
                $turn = $before->turn;
                $seat = $turn->seat;
                $cards->sameOptions($before);
                $powers->sameOptions($before);
                // La face pipée n'est retenue que pendant l'étape « move ».
                $check->true($turn->step->value === 'move' || !$turn->faceLoaded, 'pas de face pipée pendant « roll »');
                // Pendant le choix du Voleur (règle 39), ni carte ni pouvoir.
                $isWaiting = $turn->stealChoice !== null;
                $canAct = $turn->step->value === 'roll' && !$turn->hasRolled && !$isWaiting;
                $dice = $random->getInt(1, 100);
                $isNight = BoardModel::isNight($before);

                if ($canAct && $before->cards() !== [] && $dice <= 35) {
                    $request = $requests->proposed($before, $random);
                    $table->card(...$request);
                    $requests->checkPlayed($before, $table, $request);
                    $totals[$request[0]]++;
                    $totals['captures par la Poussée'] += count($table->events[0]->data['captured'] ?? []);
                    $totals['pièges posés la nuit'] += (int) ($isNight && in_array($request[0], ['pitTrap', 'spikeTrap'], true));
                } elseif ($canAct && $before->powers() !== [] && $dice <= 50) {
                    $options = $before->powers();
                    $option = $options[$random->getInt(0, count($options) - 1)];

                    if ($option->blind) {
                        // La nuit : Coup de bouclier à l'aveugle, d'un côté tiré au hasard.
                        $side = ['ahead', 'behind'][$random->getInt(0, 1)];
                        $table->power('shieldBash', 1, null, null, $side);
                        $hit = $nights->blindBash($before, $table, $side, $powers);
                        $totals[$hit ? "bouclier à l'aveugle touché" : "bouclier à l'aveugle raté"]++;
                    } else {
                        $target = $option->targets[$random->getInt(0, count($option->targets) - 1)];
                        $table->power($option->power->value, $option->pawn, intdiv($target->playerId, 10), $target->pawn);
                    }

                    $check->same(['powerUsed'], $table->eventTypes(), 'pouvoir');
                    $totals['steal'] += (int) ($option->power->value === 'steal');
                    if ($option->power->value === 'steal') {
                        $steals->afterSteal($before, $table);
                        $totals['vols à la main pleine'] += (int) ($table->state->turn->stealChoice !== null);
                    }
                } elseif ($dice <= 58) {
                    // Demande au hasard : acceptée si et seulement si elle devait l'être.
                    $request = $requests->random($before, $random);
                    $accepted = $requests->isAccepted($before, $request);
                    $snapshot = serialize($before);

                    try {
                        $table->card(...$request);
                        $check->true($accepted, 'carte acceptée = carte permise');
                        $requests->checkPlayed($before, $table, $request);
                        $totals['demandes au hasard acceptées']++;
                    } catch (RuleException $exception) {
                        $check->same([false, $canAct ? 'ILLEGAL_CARD' : 'WRONG_STEP'], [$accepted, $exception->ruleCode], 'refus');
                        $check->same($snapshot, serialize($table->state), 'refus : rien ne change');
                        $totals[$exception->ruleCode]++;
                        $totals['pose refusée (piège caché)'] += (int) ($exception->getMessage() === TrapPlacement::HIDDEN_TRAP);
                        // Rien ne s'est passé : les événements de l'action précédente ne comptent plus.
                        $table->events = [];
                    }
                } elseif ($isWaiting) {
                    $totals[$steals->playChoice($table, $random)]++;
                } elseif ($dice <= 60) {
                    $table->nowMs = $turn->deadlineMs;
                    $table->expire();
                } elseif ($turn->step->value === 'roll') {
                    $face = $random->getInt(1, 6);
                    $cursed = $before->players[$seat]->cursed;
                    $expected = $turn->loadedFace ?? ($cursed ? max(1, intdiv($face, 2)) : $face);
                    $table->roll($face);
                    $data = $table->events[0]->data;
                    $check->same(
                        [$expected, $turn->loadedFace !== null, $cursed],
                        [$data['face'], $data['loaded'], $data['cursed']],
                        'lancer avec les cartes',
                    );
                    $faceLoaded = $data['loaded'];
                    $totals['Dé pipé 6'] += (int) ($data['loaded'] && $data['face'] === 6);
                    $totals['lancers maudits'] += (int) $cursed;
                    $totals['maudit : 6 devient 3'] += (int) ($cursed && $face === 6);
                } else {
                    $check->same($faceLoaded, $turn->faceLoaded, 'face pipée retenue');
                    $movable = $table->movable();
                    $table->move($movable[$random->getInt(0, count($movable) - 1)]);
                    $sprung = $traps->afterMove($before, $table);
                    $moves->validMove($before, $table, $faceLoaded, $sprung === 'pitTrap');
                    $totals['Fosses déclenchées'] += (int) ($sprung === 'pitTrap');
                    $totals['Pics déclenchés'] += (int) ($sprung === 'spikeTrap');
                    // Le Voleur arrêté sur le piège d'un autre : rien ne se passe.
                    $data = $table->events[0]->data;
                    $isOddFace = $before->turn->face % 2 === 1;
                    $totals['Cheval pipé à 1, 3 ou 5'] += (int) ($faceLoaded && $data['pawn'] === 0 && $isOddFace);
                    $square = $data['to'] <= 54 ? (14 * ($seat - 1) + $data['to']) % 56 : null;
                    $trap = $before->trapAt($square);
                    $totals['Voleur sur un piège'] += (int) ($data['pawn'] === 3 && $trap !== null && $trap->ownerId !== $seat * 10);
                    // La nuit : capture d'un adversaire caché, Voleur plus rapide, blocage traversé.
                    $byDay = $before->copy();
                    $byDay->clock = null;
                    $steps = $before->turn->face + (int) $data['trot'] + 2 * (int) $data['shadow'];
                    $path = BoardModel::walk($data['from'], $steps);
                    $totals['captures surprises'] += (int) ($isNight && $data['captured'] !== []);
                    $totals['Voleur +2'] += (int) $data['shadow'];
                    $totals['blocages traversés la nuit'] += (int) ($isNight && BoardModel::blockedSteps($byDay, $seat, $path) !== []);
                }

                $after = $table->state;
                $types = $table->eventTypes();
                $rounds->afterAction($before, $table);
                $cooldowns->afterAction($before, $table);
                $nights->events($before, $table);
                $phases = array_map(fn ($e) => [$e->type->value, $e->data['phase'] ?? null], $table->events);
                $totals['nuits'] += (int) in_array(['phaseChanged', 'night'], $phases, true);

                // Vue de chaque joueur : la nuit, rien des personnages adverses (calcul
                // coûteux, évité quand rien n'a changé).
                if ($after->status === GameStatus::Playing && $table->events !== []) {
                    $nights->noLeak($after, $random);
                }
                $cards->cardsKept($after);
                $cards->draws($after, $table->events);
                $traps->trapsKept($after);
                // Calcul coûteux, évité quand il n'y a rien à cacher (aucun piège posé)
                // ou quand rien n'a changé (demande refusée : état déjà contrôlé).
                if ($after->traps !== [] && $table->events !== []) {
                    $traps->noLeak($after);
                }
                $moves->someoneCanMove($after);
                $totals['tours sautés'] += $traps->skips($before, $table);
                $totals['tours en plus'] += (int) in_array('bonusTurn', $types, true);
                $totals['défausse mélangée'] += (int) in_array('deckShuffled', $types, true);
                $totals['cartes après une capture'] += count(array_filter($table->events, fn ($e) => ($e->data['reason'] ?? '') === 'capture'));

                if ($after->turn === null) {
                    continue;
                }

                // Sprint double : jamais pendant le tour en plus ; à la fin du tour,
                // tour en plus si le joueur est encore en jeu (sauté s'il est tombé
                // dans une Fosse), sinon la main passe.
                $check->true(!($after->turn->bonus && $after->turn->sprintPending), 'pas de Sprint pendant le tour en plus');
                $check->true($turn->sprintPending || !in_array('bonusTurn', $types, true), 'tour en plus seulement après un Sprint');
                $isNewTurn = $after->turn->seat !== $seat || array_intersect(['bonusTurn', 'turnSkipped'], $types) !== [];

                if ($isNewTurn && $turn->sprintPending) {
                    $stillIn = $after->players[$seat]->rank === null && !in_array('turnSkipped', $types, true);
                    $check->same($stillIn, $after->turn->seat === $seat && $after->turn->bonus, 'tour en plus du Sprint double');
                }

                // Nouveau tour sans pioche : main pleine, ou plus rien à piocher.
                $drew = in_array('turn', array_map(fn ($e) => $e->data['reason'] ?? null, $table->events), true);
                if ($isNewTurn && !$drew) {
                    $isFull = count($after->players[$after->turn->seat]->hand) === 4;
                    $isEmpty = $after->deck === [] && $after->discard === [];
                    $check->true($isFull || $isEmpty, 'pas de pioche : main pleine ou rien à piocher');
                    $totals[$isFull ? 'pioche sautée (main pleine)' : 'pioche impossible (rien à piocher)']++;
                }
            }

            $ranks = $table->ranks();
            sort($ranks);
            $check->same(range(1, $playerCount), $ranks, "classement de la partie $seed");
        }

        echo '          ', json_encode($totals, JSON_UNESCAPED_UNICODE), PHP_EOL;

        // La simulation n'a de valeur que si elle passe par tous les cas. À deux, au
        // plus 8 cartes en main et 4 pièges : il en reste toujours au moins 3 à piocher.
        foreach ($totals as $name => $count) {
            $isImpossible = $playerCount === 2 && $name === 'pioche impossible (rien à piocher)';
            $check->same(!$isImpossible, $count > 0, "au moins un cas « $name »");
        }
    };
}

return $cases;
