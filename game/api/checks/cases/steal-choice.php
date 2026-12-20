<?php

// Vol à la main pleine (règle 39) : la carte volée attend le choix du Voleur pendant
// « roll ». drop null la jette ; drop = i jette la carte i de sa main et garde la
// carte volée (à la fin). Temps écoulé : elle est jetée. Le Voleur voit la carte
// jetée ; le Voleur et le volé voient la carte volée ; les autres, ni l'une ni l'autre.
// Voleur de la place 1 en case 10 ; Cheval de la place 3 en case 13 (progress 41).
// La place 2 regarde. Écrit à la main, d'après docs/api.md.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\NightSetup;
use Ludo\Checks\StealInvariants;
use Ludo\Checks\Table;
use Ludo\Rules\RuleException;

$fullHand = ['loadedDice', 'doubleSprint', 'cursedRoll', 'forcePush'];

/** Le Voleur (main $thiefHand) vole le volé, qui n'a que la Fosse piégée. */
$steal = fn (array $thiefHand, array $seats = [1, 2, 3]): Table => (new Table(
    [1 => [null, null, null, 10], 3 => [41, null, null, null]],
    $seats,
))->setCards([1 => $thiefHand, 3 => ['pitTrap']])->power('steal', 3, 3, 0);

/** Ce que reçoit chaque lecteur de « stealResolved » : [Voleur, volé, place 2, hors partie]. */
$readers = fn (Table $table): array => array_map(
    fn (int $reader) => $table->events[array_search('stealResolved', $table->eventTypes(), true)]->dataFor($reader),
    [10, 30, 20, -1],
);

$waitMessage = "Choisissez d'abord quoi faire de la carte volée : la jeter, ou la garder en jetant une de vos cartes.";

return [
    'Main pleine : le Vol est permis, la carte volée attend le choix' => function (Checker $check) use ($steal, $fullHand): void {
        $offered = (new Table([1 => [null, null, null, 10], 3 => [41, null, null, null]], [1, 3]))
            ->setCards([1 => $fullHand, 3 => ['pitTrap']])->targets('steal');
        $check->same([[3, 0, 10, 41]], $offered, 'proposé avec 4 cartes');

        $table = $steal($fullHand);
        $event = $table->events[0];
        $check->same([['powerUsed'], ['stolen' => 'pitTrap'], [10, 30]], [$table->eventTypes(), $event->secret, $event->readers], 'le Vol habituel');
        $check->same([$fullHand, []], [$table->hand(1), $table->hand(3)], 'pas encore dans sa main');
        $pending = $table->state->turn->stealChoice;
        $check->same(['pitTrap', 30, 'roll', false], [$pending->card->value, $pending->victimId, $table->step(), $table->state->turn->hasRolled], 'en attente pendant « roll »');
        $check->same(3, $table->state->players[1]->cooldowns[3], 'Voleur en recharge');
    },
    'Pendant le choix : rien d\'autre, et seul le Voleur voit la carte' => function (Checker $check) use ($steal, $fullHand, $waitMessage): void {
        $table = $steal($fullHand);
        $thief = NightSetup::viewOf($table, 1)['turn'];
        $check->same([['card' => 'pitTrap'], [], []], [$thief['stealChoice'], $thief['cards'], $thief['powers']], 'le Voleur : la carte, ni carte ni pouvoir proposés');
        foreach ([2 => 'un autre joueur', 3 => 'le volé'] as $seat => $label) {
            $check->same(['card' => null], NightSetup::viewOf($table, $seat)['turn']['stealChoice'], $label);
        }
        $check->same([], $table->state->cards(), 'aucune carte jouable');
        $check->same($waitMessage, $table->refused(RuleException::WRONG_STEP, fn () => $table->roll(3)), 'lancer');
        $check->same($waitMessage, $table->refused(RuleException::WRONG_STEP, fn () => $table->card('loadedDice', 6)), 'carte');
        $check->same($waitMessage, $table->refused(RuleException::WRONG_STEP, fn () => $table->power('swap', 2, 1, 3)), 'pouvoir');
    },
    'drop null : la carte volée part à la défausse' => function (Checker $check) use ($steal, $fullHand, $readers): void {
        $table = $steal($fullHand);
        $total = $table->cardTotal();
        $deadline = $table->state->turn->deadlineMs;
        $table->stealChoice(null);
        $check->same(['stealResolved'], $table->eventTypes(), 'événement');
        $check->same([$fullHand, 'pitTrap', null], [$table->hand(1), end($table->state->discard)->value, $table->state->turn->stealChoice], 'main inchangée, carte jetée');
        $check->same([$total, 1, 'roll', $deadline, false], [$table->cardTotal(), $table->activeSeat(), $table->step(), $table->state->turn->deadlineMs, $table->events[0]->isAutomatic()], 'même tour, demandé par le joueur');
        $check->same([
            ['kept' => false, 'dropped' => 'pitTrap', 'stolen' => 'pitTrap', 'automatic' => false],
            ['kept' => false, 'dropped' => null, 'stolen' => 'pitTrap', 'automatic' => false],
            ['kept' => false, 'dropped' => null, 'stolen' => null, 'automatic' => false],
            ['kept' => false, 'dropped' => null, 'stolen' => null, 'automatic' => false],
        ], $readers($table), 'Voleur, volé, autre joueur, hors partie');
        $check->same($readers($table)[3], $table->events[0]->storedData(), 'colonne data : la version la plus cachée');
        $table->roll(3);
        $check->same('move', $table->step(), 'puis il lance');
    },
    'drop i : la carte i part, la carte volée va à la fin de sa main' => function (Checker $check) use ($steal, $fullHand, $readers): void {
        $table = $steal($fullHand);
        $total = $table->cardTotal();
        $table->stealChoice(1);
        $check->same([['loadedDice', 'cursedRoll', 'forcePush', 'pitTrap'], 'doubleSprint', $total], [$table->hand(1), end($table->state->discard)->value, $table->cardTotal()], 'échange');
        $check->same([
            ['kept' => true, 'dropped' => 'doubleSprint', 'stolen' => 'pitTrap', 'automatic' => false],
            ['kept' => true, 'dropped' => null, 'stolen' => 'pitTrap', 'automatic' => false],
            ['kept' => true, 'dropped' => null, 'stolen' => null, 'automatic' => false],
            ['kept' => true, 'dropped' => null, 'stolen' => null, 'automatic' => false],
        ], $readers($table), 'Voleur, volé, autre joueur, hors partie');
        $check->true(in_array('pitTrap', array_map(fn ($option) => $option->card->value, $table->state->cards()), true), 'la carte volée est jouable');
        (new StealInvariants($check))->views($table->events[0], 10, 30, [10, 20, 30]);
    },
    'Indice hors de la main : refusé, rien ne change' => function (Checker $check) use ($steal, $fullHand): void {
        $table = $steal($fullHand);
        foreach ([4, -1, 99] as $drop) {
            $check->same(
                "Cette carte n'est pas dans votre main : choisissez de 0 à 3, ou rien pour jeter la carte volée.",
                $table->refused(RuleException::ILLEGAL_POWER, fn () => $table->stealChoice($drop)),
                "indice $drop",
            );
        }
    },
    'Aucun choix en attente : refusé' => function (Checker $check) use ($steal): void {
        $table = $steal(['loadedDice']);
        $check->same([['loadedDice', 'pitTrap'], null], [$table->hand(1), $table->state->turn->stealChoice], 'main pas pleine : la carte entre dans la main');
        $check->same("Aucune carte volée n'attend votre choix.", $table->refused(RuleException::WRONG_STEP, fn () => $table->stealChoice(null)), 'refus');
    },
    'Temps écoulé pendant le choix : « timedOut », puis la carte volée jetée' => function (Checker $check) use ($steal, $fullHand, $readers): void {
        $table = $steal($fullHand);
        $total = $table->cardTotal();
        $discard = count($table->state->discard);
        $table->nowMs = $table->state->turn->deadlineMs;
        $table->expire();
        $check->same(['timedOut', 'stealResolved'], array_slice($table->eventTypes(), 0, 2), 'ordre des événements');
        $check->same([10, 10], [$table->events[0]->playerId, $table->events[1]->playerId], 'le même joueur');
        $check->same([true, $fullHand, $total, $discard + 1], [$table->events[1]->isAutomatic(), $table->hand(1), $table->cardTotal(), count($table->state->discard)], 'jetée automatiquement');
        $check->same(
            ['kept' => false, 'dropped' => 'pitTrap', 'stolen' => 'pitTrap', 'automatic' => true],
            $readers($table)[0],
            'le Voleur',
        );
        $check->same(['kept' => false, 'dropped' => null, 'stolen' => null, 'automatic' => true], $readers($table)[2], 'un autre joueur');
        $check->same([2, null], [$table->activeSeat(), $table->state->turn->stealChoice], 'puis la main passe');
    },
    'Départ pendant le choix : la carte volée n\'est pas perdue' => function (Checker $check) use ($steal, $fullHand): void {
        // Le Voleur part : ses cartes et la carte volée vont à la défausse.
        $table = $steal($fullHand);
        $total = $table->cardTotal();
        $table->leave(1);
        $check->same([$total, 'pitTrap', 2], [$table->cardTotal(), end($table->state->discard)->value, $table->activeSeat()], 'le Voleur part');

        // À deux, le volé part : la partie finit, la carte volée va à la défausse.
        $table = $steal($fullHand, [1, 3]);
        $total = $table->cardTotal();
        $table->leave(3);
        $check->same(['finished', $total], [$table->state->status->value, $table->cardTotal()], 'partie finie');

        // Un autre joueur part : le choix attend toujours.
        $table = $steal($fullHand);
        $table->leave(2);
        $check->same('pitTrap', $table->state->turn->stealChoice->card->value, 'toujours en attente');
    },
];
