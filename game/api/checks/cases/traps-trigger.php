<?php

// Déclencher un piège (règle 27) : seulement à la fin d'un « move » d'un personnage
// adverse du poseur, sur sa case. Partie à 2 : place 1 (joueur 10), place 3 (joueur 30).
// Place 1 : case commune = progress. Place 3 : case = (28 + progress) % 56.
// Personnages : 0 Cheval, 1 Chevalier, 2 Mage, 3 Voleur.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Checks\TrapSetup;
use Ludo\Rules\Powers\ArcaneShield;

/** Table à 2 joueurs, avec ces positions et ces pièges [place du poseur, carte, case]. */
$table = fn (array $pawns, array $traps): Table => TrapSetup::place(new Table($pawns, [1, 3]), $traps);

/** Données publiques du premier « trapTriggered » de la dernière action, ou null. */
$sprung = function (Table $table): ?array {
    foreach ($table->events as $event) {
        if ($event->type->value === 'trapTriggered') {
            return [$event->playerId, $event->data, $event->secret, $event->readers];
        }
    }

    return null;
};

$pit = fn (int $pawn, int $from) => [
    'ownerId' => 30, 'card' => 'pitTrap', 'square' => $from, 'pawn' => $pawn, 'from' => $from, 'to' => $from, 'turnLost' => true,
];

return [
    'Fosse piégée après un 6 : le tour s\'arrête sans relance, le prochain sera sauté' => function (Checker $check) use ($table, $sprung, $pit): void {
        $t = $table([1 => [null, 10, null, null]], [[3, 'pitTrap', 16]])->roll(6)->move(1);
        $check->same(['moved', 'trapTriggered', 'cardDrawn'], $t->eventTypes(), 'événements');
        $check->same(false, $t->events[0]->data['extraRoll'], 'pas de relance malgré le 6');
        $check->same([10, $pit(1, 16), [], []], $sprung($t), 'piège visible de tous');
        $check->same([16, true, 3], [$t->pawns(1)[1], $t->state->players[1]->skipNext, $t->activeSeat()], 'après');
        $check->same([[], 'pitTrap'], [TrapSetup::of($t), end($t->state->discard)->value], 'piège retiré, carte défaussée');
    },
    'Fosse piégée après une capture : pas de relance, mais la carte de capture' => function (Checker $check) use ($table, $sprung, $pit): void {
        // Le Cheval de la place 3 est en case 16 (progress 44) ; le Chevalier y arrive avec un 3.
        $t = $table([1 => [null, 13, null, null], 3 => [44, null, null, null]], [[3, 'pitTrap', 16]]);
        $t->setCards([1 => []])->roll(3)->move(1);
        $check->same(['moved', 'cardDrawn', 'trapTriggered', 'cardDrawn'], $t->eventTypes(), 'événements dans l\'ordre');
        $check->same([[['playerId' => 30, 'pawn' => 0]], false], [$t->events[0]->data['captured'], $t->events[0]->data['extraRoll']], 'capture sans relance');
        $check->same(['capture', 10], [$t->events[1]->data['reason'], $t->events[1]->playerId], 'carte de capture gardée');
        $check->same([10, $pit(1, 16), [], []], $sprung($t), 'piège');
        $check->same([null, 3], [$t->pawns(3)[0], $t->activeSeat()], 'capturé, puis main à la place 3');
    },
    'Case à pics : recul de 5 sans capture, la relance est gardée' => function (Checker $check) use ($table, $sprung): void {
        // Le Cheval de la place 3 est en case 11 (progress 39), là où le Chevalier recule.
        $t = $table([1 => [null, 10, null, null], 3 => [39, null, null, null]], [[3, 'spikeTrap', 16]])->roll(6)->move(1);
        $check->same(['moved', 'trapTriggered'], $t->eventTypes(), 'événements');
        $data = ['ownerId' => 30, 'card' => 'spikeTrap', 'square' => 16, 'pawn' => 1, 'from' => 16, 'to' => 11, 'turnLost' => false];
        $check->same([10, $data, [], []], $sprung($t), 'piège');
        $check->same([11, 39, false], [$t->pawns(1)[1], $t->pawns(3)[0], $t->state->players[1]->skipNext], 'recul, personne capturé');
        $check->same([true, 1, 'roll'], [$t->events[0]->data['extraRoll'], $t->activeSeat(), $t->step()], 'relance gardée');
    },
    'Case à pics : jamais derrière la case de départ, pile de 3 alliés possible' => function (Checker $check) use ($table, $sprung): void {
        // Cheval et Mage sur la case de départ ; le Chevalier va de 3 à 4 et recule de 5.
        $t = $table([1 => [0, 3, 0, null]], [[3, 'spikeTrap', 4]])->roll(1)->move(1);
        $check->same(['from' => 4, 'to' => 0], array_intersect_key($sprung($t)[1], ['from' => 0, 'to' => 0]), 'recul limité à 0');
        $check->same([0, 0, 0, null], $t->pawns(1), 'trois alliés sur la case de départ');
    },
    'Le Voleur ne déclenche rien : le piège reste, secret' => function (Checker $check) use ($table, $sprung): void {
        $t = $table([1 => [null, null, null, 10]], [[3, 'pitTrap', 16]])->roll(6)->move(3);
        $check->same([['moved'], null, true], [$t->eventTypes(), $sprung($t), $t->events[0]->data['extraRoll']], 'rien ne se passe');
        $check->same([[3, 'pitTrap', 16]], TrapSetup::of($t), 'le piège reste');
    },
    'Le poseur ne craint pas ses propres pièges ; un passage ne déclenche rien' => function (Checker $check) use ($table, $sprung): void {
        $t = $table([1 => [null, 10, null, null]], [[1, 'pitTrap', 16], [3, 'spikeTrap', 13]])->roll(6)->move(1);
        $check->same([['moved'], null], [$t->eventTypes(), $sprung($t)], 'rien sur son piège, rien en passant sur la case 13');
        $check->same(2, count($t->state->traps), 'les deux pièges restent');
    },
    'Trot, recul de l\'arrivée et Saut d\'obstacle : la case finale déclenche' => function (Checker $check) use ($table, $sprung, $pit): void {
        // Trot : Cheval en 10 avec un 5, il avance de 6.
        $t = $table([1 => [10, null, null, null]], [[3, 'pitTrap', 16]])->roll(5)->move(0);
        $check->same([true, $pit(0, 16)], [$t->events[0]->data['trot'], $sprung($t)[1]], 'trot');

        // Recul : Chevalier en 50 avec un 6 → 54 puis 52 ; Case à pics en 52.
        $t = $table([1 => [null, 50, null, null]], [[3, 'spikeTrap', 52]])->roll(6)->move(1);
        $check->same([true, 47], [$t->events[0]->data['bounced'], $t->pawns(1)[1]], 'recul puis pics');

        // Saut : blocage de la place 3 en case 12 (progress 40), le Cheval le saute avec un 6.
        $t = $table([1 => [10, null, null, null], 3 => [40, 40, null, null]], [[3, 'pitTrap', 16]])->roll(6)->move(0);
        $check->same([true, $pit(0, 16)], [$t->events[0]->data['jump'], $sprung($t)[1]], 'saut');
    },
    'La Protection arcanique ne protège pas des pièges' => function (Checker $check) use ($table, $sprung, $pit): void {
        // Mage sur l'étoile 9 ; le Chevalier arrive en 12, à 3 cases : protégé.
        $t = $table([1 => [null, 6, 9, null]], [[3, 'pitTrap', 12]])->roll(6)->move(1);
        $check->true(ArcaneShield::covers($t->state->players[1], 1), 'Chevalier protégé par son Mage');
        $check->same($pit(1, 12), $sprung($t)[1], 'piège déclenché quand même');
    },
    'Arrivée par Poussée, Coup de bouclier, Échange ou Case à pics : rien' => function (Checker $check) use ($table, $sprung): void {
        // Poussée de force : le Cheval de la place 3 recule de la case 18 (progress 46) à 16.
        $t = $table([3 => [46, null, null, null]], [[1, 'pitTrap', 16]])->setCards([1 => ['forcePush']]);
        $t->card('forcePush', null, 3, 0);
        $check->same([['cardPlayed'], 44, false], [$t->eventTypes(), $t->pawns(3)[0], $t->state->players[3]->skipNext], 'Poussée');

        // Coup de bouclier : Chevalier en 17, le Cheval de la place 3 recule de la case 18 à 15.
        $t = $table([1 => [null, 17, null, null], 3 => [46, null, null, null]], [[1, 'pitTrap', 15]]);
        $t->power('shieldBash', 1, 3, 0);
        $check->same([['powerUsed'], 43, 1], [$t->eventTypes(), $t->pawns(3)[0], count($t->state->traps)], 'Coup de bouclier');

        // Échange : Mage en 16 (piège de la place 1), Cheval de la place 3 en case 20 (piège de la place 3).
        $t = $table([1 => [null, null, 16, null], 3 => [48, null, null, null]], [[1, 'pitTrap', 16], [3, 'spikeTrap', 20]]);
        $t->power('swap', 2, 3, 0);
        $check->same([['powerUsed'], 20, 44, 2], [$t->eventTypes(), $t->pawns(1)[2], $t->pawns(3)[0], count($t->state->traps)], 'Échange');

        // Case à pics qui fait reculer sur une Fosse : seule la Case à pics agit.
        $t = $table([1 => [null, 10, null, null]], [[3, 'spikeTrap', 16], [3, 'pitTrap', 11]])->roll(6)->move(1);
        $check->same([11, false, [[3, 'pitTrap', 11]]], [$t->pawns(1)[1], $t->state->players[1]->skipNext, TrapSetup::of($t)], 'pics puis Fosse');
        $check->same('spikeTrap', $sprung($t)[1]['card'], 'un seul piège');
    },
];
