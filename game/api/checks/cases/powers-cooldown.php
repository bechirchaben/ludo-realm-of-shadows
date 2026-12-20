<?php

// Recharge des pouvoirs (règle 38) : Mage 3, Chevalier 2 (de jour comme à l'aveugle
// la nuit), Voleur 3, Cheval 0. Le compteur baisse au début de chaque tour de ce
// joueur : un tour sauté compte, le tour en plus d'un Sprint double et une relance non.
// Joueur de la place n : identifiant n × 10. Place 3 : case = progress + 28 (moins 56).
// Écrit à la main, d'après docs/api.md.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\NightSetup;
use Ludo\Checks\Table;

/** Le temps du tour en cours finit : la main passe. */
$pass = function (Table $table): Table {
    $table->nowMs = $table->state->turn->deadlineMs;

    return $table->expire();
};

/** Pouvoirs proposés au joueur actif (noms). */
$offered = fn (Table $table): array => array_map(fn ($option) => $option->power->value, $table->state->powers());

/** Mage de la place 1 en 20, son Voleur en 23 : l'Échange entre alliés est toujours possible. */
$mageTable = fn (array $seats = [1, 3]): Table => new Table([1 => [null, null, 20, 23]], $seats);

$mageRefusal = fn (int $turns): string => sprintf(
    'Pouvoir en recharge : le Mage pourra le réutiliser dans %d %s.',
    $turns,
    $turns === 1 ? 'tour' : 'tours',
);

return [
    'Recharge après usage : Mage 3, Chevalier 2, Voleur 3, Cheval 0' => function (Checker $check) use ($mageTable): void {
        $check->same([0, 0, 3, 0], $mageTable()->power('swap', 2, 1, 3)->state->players[1]->cooldowns, 'Mage, même avec un allié');

        $knight = new Table([1 => [null, 20, null, null], 2 => [7, null, null, null]]);
        $check->same([0, 2, 0, 0], $knight->power('shieldBash', 1, 2, 0)->state->players[1]->cooldowns, 'Chevalier');

        $thief = (new Table([1 => [null, null, null, 10], 3 => [41, null, null, null]], [1, 3]))->setCards([3 => ['pitTrap']]);
        $check->same([0, 0, 0, 3], $thief->power('steal', 3, 3, 0)->state->players[1]->cooldowns, 'Voleur');

        // Cheval en 18, blocage de la place 2 en case 20 : il le saute avec un 3.
        $horse = (new Table([1 => [18, null, null, null], 2 => [6, 6, null, null]]))->roll(3);
        $check->true($horse->state->moves()[0]->jump, 'saut proposé');
        $horse->move(0);
        $check->same([true, [0, 0, 0, 0]], [$horse->events[0]->data['jump'], $horse->state->players[1]->cooldowns], 'Cheval : jamais de recharge');
        $check->same([0, 0, 0, 0], $horse->state->players[2]->cooldowns, 'les autres joueurs : rien');
    },
    'Le compteur baisse au début de chacun de ses tours, puis le pouvoir revient' => function (Checker $check) use ($pass, $offered, $mageTable, $mageRefusal): void {
        $table = $mageTable()->power('swap', 2, 1, 3);
        $check->same('Vous avez déjà utilisé un pouvoir pendant ce tour.', $table->powerRefusal('swap', 2, 1, 3), 'même tour : un seul pouvoir');
        $pass($table);
        $check->same([3, 3], [$table->activeSeat(), $table->state->players[1]->cooldowns[2]], 'pendant le tour des autres : 3');

        foreach ([2, 1] as $turns) {
            $pass($table);
            $check->same([1, $turns], [$table->activeSeat(), $table->state->players[1]->cooldowns[2]], "son tour : $turns");
            $check->same([], $offered($table), "$turns : pas proposé");
            $check->same($mageRefusal($turns), $table->powerRefusal('swap', 2, 1, 3), "$turns : refusé");
            $pass($table);
        }

        $pass($table);
        $check->same([0, ['swap']], [$table->state->players[1]->cooldowns[2], $offered($table)], 'trois tours plus tard : de nouveau proposé');
        $table->power('swap', 2, 1, 3);
        $check->same(3, $table->state->players[1]->cooldowns[2], 'et une nouvelle recharge');
    },
    'Une relance ne fait pas baisser le compteur' => function (Checker $check) use ($mageTable): void {
        $table = $mageTable()->power('swap', 2, 1, 3)->roll(6);
        $table->move(2);
        $check->same([1, 'roll', 3], [$table->activeSeat(), $table->step(), $table->state->players[1]->cooldowns[2]], 'relance, même tour');
    },
    'Un tour sauté par une Fosse compte' => function (Checker $check) use ($pass, $mageTable): void {
        $table = $mageTable()->power('swap', 2, 1, 3);
        $table->state->players[1]->skipNext = true;
        $pass($table);
        $pass($table);
        $check->true(in_array('turnSkipped', $table->eventTypes(), true), 'son tour est sauté');
        $check->same([3, 2], [$table->activeSeat(), $table->state->players[1]->cooldowns[2]], 'le tour sauté a compté');
        $pass($table);
        $check->same([1, 1], [$table->activeSeat(), $table->state->players[1]->cooldowns[2]], 'puis son tour suivant');
    },
    'Le tour en plus d\'un Sprint double ne compte pas' => function (Checker $check) use ($pass, $offered, $mageTable, $mageRefusal): void {
        $table = $mageTable()->setCards([1 => ['doubleSprint']])->power('swap', 2, 1, 3)->card('doubleSprint');
        $pass($table);
        $check->same([['timedOut', 'bonusTurn'], true, 3], [array_slice($table->eventTypes(), 0, 2), $table->state->turn->bonus, $table->state->players[1]->cooldowns[2]], 'tour en plus : toujours 3');
        $check->same([[], $mageRefusal(3)], [$offered($table), $table->powerRefusal('swap', 2, 1, 3)], 'pas de pouvoir pendant le tour en plus');
        $pass($table);
        $pass($table);
        $check->same([1, 2], [$table->activeSeat(), $table->state->players[1]->cooldowns[2]], 'son vrai tour suivant : 2');
    },
    'Chevalier : 2 tours, de jour comme à l\'aveugle la nuit' => function (Checker $check) use ($pass, $offered): void {
        // Nuit (tour complet 6) : le Chevalier en 20 frappe devant, dans le vide.
        $table = NightSetup::at(new Table([1 => [null, 20, null, null]], [1, 3]))->power('shieldBash', 1, null, null, 'ahead');
        $check->same(2, $table->state->players[1]->cooldowns[1], 'recharge après un coup dans le vide');
        $pass($table);
        $pass($table);
        $check->same([1, 1, 'night'], [$table->activeSeat(), $table->state->players[1]->cooldowns[1], $table->state->clock->phase()->value], 'son tour suivant');
        $check->same([], $offered($table), 'pas proposé');
        $check->same(
            'Pouvoir en recharge : le Chevalier pourra le réutiliser dans 1 tour.',
            $table->powerRefusal('shieldBash', 1, null, null, 'behind'),
            "à l'aveugle : refusé",
        );
        $pass($table);
        $pass($table);
        $check->same([0, 'day'], [$table->state->players[1]->cooldowns[1], $table->state->clock->phase()->value], 'deux tours plus tard, de jour : disponible');
    },
    'Refusé en recharge, mais un autre personnage garde son pouvoir' => function (Checker $check) use ($pass, $mageTable, $mageRefusal): void {
        // Chevalier en 21, Cheval de la place 3 en case 22 (progress 50).
        $table = new Table([1 => [null, 21, 20, 23], 3 => [50, null, null, null]], [1, 3]);
        $table->power('swap', 2, 1, 3);
        $pass($table);
        $pass($table);
        $check->same($mageRefusal(2), $table->powerRefusal('swap', 2, 1, 3), 'Mage en recharge');
        $check->same('Seul le Chevalier peut utiliser le Coup de bouclier.', $table->powerRefusal('shieldBash', 2, 3, 0), 'mauvais personnage : le refus habituel');
        $table->power('shieldBash', 1, 3, 0);
        $check->same([0, 2, 2, 0], $table->state->players[1]->cooldowns, 'Chevalier utilisé : chacun son compteur');
    },
    'Compteurs visibles de tous, même pour un personnage caché la nuit' => function (Checker $check) use ($mageTable): void {
        $table = NightSetup::at($mageTable()->power('swap', 2, 1, 3));
        $seen = NightSetup::viewOf($table, 3)['players'][0]['pawns'];
        $check->same([[0, false], [0, false], [3, true], [0, true]], array_map(fn ($pawn) => [$pawn['cooldown'], $pawn['hidden']], $seen), 'vu par la place 3');
        $check->same([0, 0, 3, 0], array_column(NightSetup::viewOf($table, 1)['players'][0]['pawns'], 'cooldown'), 'vu par son joueur');
    },
];
