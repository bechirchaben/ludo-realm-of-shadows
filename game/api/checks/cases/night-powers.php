<?php

// Pouvoirs et cartes la nuit (règles 34 et 35) : rien ne vise un adversaire (Vol,
// Échange, Poussée de force), le Coup de bouclier frappe à l'aveugle un côté, et un
// piège se pose sans tenir compte des adversaires cachés. Joueur de la place n :
// identifiant n × 10. Case commune : place 2 = progress + 14, place 3 = progress + 28
// (moins 56). Écrit à la main, d'après docs/api.md.

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\NightSetup;
use Ludo\Checks\Table;

/** Une table de nuit (places 1, 2 et 3 par défaut). */
$night = fn (array $pawns, array $seats = [1, 2, 3], int $seed = 1): Table
    => NightSetup::at(new Table($pawns, $seats, $seed));

/** Noms des cartes proposées au joueur actif. */
$cardNames = fn (Table $table): array => array_map(fn ($option) => $option->card->value, $table->state->cards());

/** Ce que reçoit du Coup de bouclier à l'aveugle un joueur qui n'a pas été repoussé. */
$unseen = fn (string $side, ?int $knight, ?array $captured = null): array => [
    'power' => 'shieldBash', 'pawn' => 1, 'side' => $side, 'blind' => true, 'target' => null,
    'from' => $knight, 'to' => $knight, 'targetFrom' => null, 'targetTo' => null, 'captured' => $captured, 'resisted' => null,
];

return [
    'Vol et Échange vers un adversaire : refusés la nuit, sans rien dire de sa case' => function (Checker $check) use ($night): void {
        // Voleur et Mage de la place 1 en 10 et 20 ; Cheval de la place 3 en case 13 (progress 41).
        $pawns = [1 => [null, null, 20, 10], 3 => [41, null, null, 57]];
        $day = new Table($pawns, [1, 3]);
        $check->true($day->targets('steal') !== [] && $day->targets('swap') !== [], 'de jour : proposés');
        $check->same("Le personnage visé n'est pas sur le circuit (écurie, couloir ou arrivée).", $day->powerRefusal('swap', 2, 3, 3), 'de jour : couloir');

        $table = $night($pawns, [1, 3]);
        $check->same([[], [[1, 3, 10, 20]]], [$table->targets('steal'), $table->targets('swap')], 'la nuit : seulement son Voleur');
        $check->same('Le Vol à la tire sur un adversaire est impossible la nuit.', $table->powerRefusal('steal', 3, 3, 0), 'Vol');
        $swap = "L'Échange téléporté sur un adversaire est impossible la nuit.";
        foreach ([0 => 'à portée', 3 => 'dans le couloir', 1 => "à l'écurie"] as $pawn => $label) {
            $check->same($swap, $table->powerRefusal('swap', 2, 3, $pawn), "Échange, cible $label");
        }
    },
    "Échange entre alliés la nuit : seul son joueur voit les cases" => function (Checker $check) use ($night): void {
        $table = $night([1 => [null, null, 20, 23]])->power('swap', 2, 1, 3);
        $check->same([null, null, 23, 20], $table->pawns(1), 'échangés');
        $event = $table->events[0];
        $truth = [
            'power' => 'swap', 'pawn' => 2, 'target' => ['playerId' => 10, 'pawn' => 3],
            'from' => 20, 'to' => 23, 'targetFrom' => 23, 'targetTo' => 20, 'captured' => [], 'resisted' => [],
        ];
        $check->same($truth + ['hidden' => false], $event->dataFor(10), 'son joueur');
        $hidden = array_replace($truth, ['pawn' => null, 'target' => null, 'from' => null, 'to' => null, 'targetFrom' => null, 'targetTo' => null]);
        $check->same($hidden + ['hidden' => true], $event->dataFor(20), 'un autre joueur');
        $check->same($hidden + ['hidden' => true], $event->dataFor(-1), 'hors partie');
    },
    'Poussée de force : refusée et pas proposée la nuit ; Lancer maudit permis' => function (Checker $check) use ($night, $cardNames): void {
        $pawns = [1 => [10, null, null, null], 3 => [41, null, null, 57]];
        $hands = [1 => ['forcePush', 'cursedRoll'], 3 => []];
        $check->same(['forcePush', 'cursedRoll'], $cardNames((new Table($pawns, [1, 3]))->setCards($hands)), 'de jour');

        $table = $night($pawns, [1, 3])->setCards($hands);
        $check->same(['cursedRoll'], $cardNames($table), 'la nuit');
        foreach ([0 => 'à portée', 3 => 'dans le couloir'] as $pawn => $label) {
            $check->same('La Poussée de force est impossible la nuit.', $table->cardRefusal('forcePush', null, 3, $pawn), "cible $label");
        }
        $table->card('cursedRoll', null, 3);
        $check->same([['forcePush'], 'cardPlayed'], [$table->hand(1), $table->eventTypes()[0]], 'Lancer maudit joué');
    },
    'Piège la nuit : seuls ses propres personnages empêchent la pose' => function (Checker $check) use ($night): void {
        // Place 1 en case 10 ; place 3 en case 13 (progress 41).
        $pawns = [1 => [10, null, null, null], 3 => [41, null, null, null]];
        $squares = fn (Table $table): array => $table->state->cards()[0]->squares;
        $day = (new Table($pawns, [1, 3]))->setCards([1 => ['pitTrap'], 3 => []]);
        $check->same([false, false], [in_array(10, $squares($day), true), in_array(13, $squares($day), true)], 'de jour : 10 et 13 occupées');

        $table = $night($pawns, [1, 3])->setCards([1 => ['pitTrap'], 3 => []]);
        $check->same([false, true], [in_array(10, $squares($table), true), in_array(13, $squares($table), true)], 'la nuit : 13 proposée');
        $check->same(
            'Un piège ne se pose pas sur une case où se trouve un de vos personnages.',
            $table->cardRefusal('pitTrap', square: 10),
            'sur son personnage',
        );
        $table->card('pitTrap', square: 13);
        $check->same([41, null, null, null], $table->pawns(3), 'posé sous un adversaire caché, rien ne se déclenche');
    },
    "Bouclier à l'aveugle : proposé sans cible, un côté à choisir" => function (Checker $check) use ($night): void {
        $table = $night([1 => [null, 20, null, null], 3 => [49, null, null, null]]);
        $check->same(
            [['power' => 'shieldBash', 'pawn' => 1, 'targets' => [], 'blind' => true, 'sides' => ['ahead', 'behind']]],
            NightSetup::viewOf($table, 1)['turn']['powers'],
            'vue du joueur actif',
        );
        $check->same([[], []], [NightSetup::viewOf($table, 3)['turn']['powers'], NightSetup::viewOf($table, 3)['turn']['moves']], 'vue des autres');
        $check->same([], $night([1 => [20, null, null, null]])->state->powers(), "Chevalier à l'écurie : rien");
    },
    "Bouclier à l'aveugle : touché devant ou derrière, ce que reçoit chacun" => function (Checker $check) use ($night, $unseen): void {
        // Chevalier en 20 ; Cheval de la place 3 en case 21 (progress 49) ou 19 (progress 47).
        foreach (['ahead' => 49, 'behind' => 47] as $side => $progress) {
            $table = $night([1 => [null, 20, null, null], 3 => [$progress, null, null, null]])->power('shieldBash', 1, null, null, $side);
            $event = $table->events[0];
            $truth = [
                'power' => 'shieldBash', 'pawn' => 1, 'side' => $side, 'blind' => true,
                'target' => ['playerId' => 30, 'pawn' => 0], 'from' => 20, 'to' => 20,
                'targetFrom' => $progress, 'targetTo' => $progress - 3, 'captured' => [], 'resisted' => [],
            ];
            $check->same($truth, $event->data, "$side : l'événement complet (serveur)");
            $check->same($progress - 3, $table->pawns(3)[0], "$side : recul de 3");
            $check->same(['target' => $truth['target']], $event->replay, "$side : tirage gardé pour le rejeu");
            $check->same($truth, $event->dataFor(30), "$side : le repoussé voit tout");
            $check->same($unseen($side, 20), $event->dataFor(10), "$side : le Chevalier ne sait pas qui");
            $check->same($unseen($side, null), $event->dataFor(20), "$side : un autre joueur");
            $check->same($unseen($side, null), $event->dataFor(-1), "$side : hors partie");
            $check->same([true, 'roll', false], [$table->state->turn->powerUsed, $table->step(), $table->state->turn->hasRolled], "$side : tour");
        }
    },
    "Bouclier à l'aveugle : case vide, protégée ou entrée du couloir, le pouvoir est utilisé" => function (Checker $check) use ($night, $unseen): void {
        $hit = $night([1 => [null, 20, null, null], 3 => [49, null, null, null]])->power('shieldBash', 1, null, null, 'ahead');
        $cases = [
            'case vide' => [[1 => [null, 20, null, null], 3 => [47, null, null, null]], 'ahead', 20],
            'étoile (case 23)' => [[1 => [null, 22, null, null], 3 => [51, null, null, null]], 'ahead', 22],
            'protégé par son Mage' => [[1 => [null, 24, null, null], 2 => [11, null, 9, null]], 'ahead', 24],
            'devant la case 54' => [[1 => [null, 54, null, null], 3 => [27, null, null, null]], 'ahead', 54],
            'son propre personnage' => [[1 => [21, 20, null, null]], 'ahead', 20],
        ];
        foreach ($cases as $label => [$pawns, $side, $knight]) {
            $table = $night($pawns)->power('shieldBash', 1, null, null, $side);
            $event = $table->events[0];
            $check->same([null, null, [], []], [$event->data['target'], $event->data['targetTo'], $event->data['captured'], $event->data['resisted']], "$label : personne");
            $check->same(array_map(fn ($seat) => $pawns[$seat] ?? [null, null, null, null], [1, 2, 3]), [$table->pawns(1), $table->pawns(2), $table->pawns(3)], "$label : rien ne bouge");
            $check->same([true, ['target' => null]], [$table->state->turn->powerUsed, $event->replay], "$label : pouvoir utilisé");
            $check->same($unseen($side, $knight), $event->dataFor(10), "$label : vu par le Chevalier");
        }
        // Touché ou raté, le Chevalier reçoit la même chose.
        $miss = $night([1 => [null, 20, null, null], 3 => [47, null, null, null]])->power('shieldBash', 1, null, null, 'ahead');
        $check->same($miss->events[0]->dataFor(10), $hit->events[0]->dataFor(10), 'le Chevalier ne sait jamais s\'il a touché');
        $check->same($miss->events[0]->dataFor(20), $hit->events[0]->dataFor(20), 'les autres non plus');
    },
    "Bouclier à l'aveugle : plusieurs cibles, le serveur en tire une seule" => function (Checker $check) use ($night): void {
        // Blocage de la place 3 en case 21 (progress 49) : Cheval et Voleur.
        $chosen = [];
        foreach (range(1, 30) as $seed) {
            $table = $night([1 => [null, 20, null, null], 3 => [49, null, null, 49]], [1, 3], $seed)->power('shieldBash', 1, null, null, 'ahead');
            $target = $table->events[0]->data['target'];
            $chosen[$target['pawn']] = true;
            $expected = $target['pawn'] === 0 ? [46, null, null, 49] : [49, null, null, 46];
            $check->same([30, $expected], [$target['playerId'], $table->pawns(3)], "graine $seed : un seul repoussé");
        }
        ksort($chosen);
        $check->same([0 => true, 3 => true], $chosen, 'les deux sont tirés selon la graine');
    },
    "Bouclier à l'aveugle : le repoussé capture, chacun voit ses propres pertes" => function (Checker $check) use ($night, $unseen): void {
        // Cheval de la place 3 en case 21, repoussé en case 18, où est le Voleur de la place 1.
        $table = $night([1 => [null, 20, null, 18], 3 => [49, null, null, null]])->power('shieldBash', 1, null, null, 'ahead');
        $event = $table->events[0];
        $captured = [['playerId' => 10, 'pawn' => 3]];
        $check->same([$captured, [null, 20, null, null]], [$event->data['captured'], $table->pawns(1)], 'Voleur capturé');
        $check->same($captured, $event->dataFor(30)['captured'], 'le repoussé');
        $check->same($unseen('ahead', 20, $captured), $event->dataFor(10), 'le Chevalier voit sa perte, pas la cible');
        $check->same($unseen('ahead', null), $event->dataFor(20), 'un autre joueur');
    },
    "Bouclier à l'aveugle : demandes refusées" => function (Checker $check) use ($night): void {
        $pawns = [1 => [20, 20, null, null], 3 => [49, null, null, null]];
        $table = $night($pawns);
        $check->same('La nuit, le Coup de bouclier frappe devant ou derrière, sans cible.', $table->powerRefusal('shieldBash', 1, 3, 0), 'avec une cible');
        $check->same('Seul le Chevalier peut utiliser le Coup de bouclier.', $table->powerRefusal('shieldBash', 0, null, null, 'ahead'), 'Cheval');
        $check->same(
            'Le Chevalier doit être sur le circuit pour utiliser son pouvoir.',
            $night([1 => [null, 57, null, null]])->powerRefusal('shieldBash', 1, null, null, 'behind'),
            'Chevalier dans le couloir',
        );
        $table->power('shieldBash', 1, null, null, 'behind');
        $check->same('Vous avez déjà utilisé un pouvoir pendant ce tour.', $table->powerRefusal('shieldBash', 1, null, null, 'ahead'), 'deuxième fois');
        $check->same('Choisissez le personnage visé.', (new Table($pawns, [1, 3]))->powerRefusal('shieldBash', 1, null, null, 'ahead'), 'de jour, un côté');
    },
];
