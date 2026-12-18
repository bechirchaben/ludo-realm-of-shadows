<?php

// Paquet Jour, pioche et défausse (règles 16 et 17).

declare(strict_types=1);

use Ludo\Checks\Checker;
use Ludo\Checks\Table;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;

/** [type, joueur, raison, nombre] de chaque événement, pour comparer d'un coup. */
$summary = fn (Table $table): array => array_map(fn (GameEvent $event) => [
    $event->type->value,
    $event->playerId,
    $event->data['reason'] ?? null,
    $event->data['count'] ?? null,
], $table->events);

return [
    'Lancement : 15 cartes mélangées, 2 pour chacun, puis 1 pour l\'hôte' => function (Checker $check): void {
        $table = new Table();
        $types = [['started', 10], ['cardDrawn', 10], ['cardDrawn', 20], ['cardDrawn', 30], ['cardDrawn', 40], ['cardDrawn', 10]];
        $check->same($types, array_map(fn (GameEvent $e) => [$e->type->value, $e->playerId], $table->events), 'événements');
        $check->same(
            ['start', 'start', 'start', 'start', 'turn'],
            array_map(fn (GameEvent $e) => $e->data['reason'], array_slice($table->events, 1)),
            'raisons',
        );
        $check->same([3, 2, 2, 2], array_map(fn (int $seat) => count($table->hand($seat)), [1, 2, 3, 4]), 'mains');
        $check->same([6, 0, 15], [count($table->state->deck), count($table->state->discard), $table->cardTotal()], 'paquet');

        // Les cartes sont prises sur le dessus du paquet, dans l'ordre gardé pour le rejeu.
        $deck = $table->events[0]->replay['deck'];
        $check->same([...array_slice($deck, 0, 2), $deck[8]], $table->hand(1), "main de l'hôte");
        $check->same(array_slice($deck, 2, 2), $table->hand(2), 'main de la place 2');
        $counts = array_count_values($deck);
        ksort($counts);
        $expected = GameRules::DAY_DECK;
        ksort($expected);
        $check->same($expected, $counts, 'composition du paquet');
    },
    'Le mélange change avec le hasard' => function (Checker $check): void {
        $orders = array_map(fn (int $seed) => (new Table([], [1, 3], $seed))->events[0]->replay['deck'], [1, 2, 3]);
        $check->true(count(array_unique(array_map('serialize', $orders))) > 1, 'ordres différents');
    },
    'Cartes piochées : leur nom seulement pour celui qui les reçoit' => function (Checker $check): void {
        $table = new Table([], [1, 3]);

        foreach (array_slice($table->events, 1) as $event) {
            $check->same([$event->playerId], $event->readers, 'lecteurs');
            $check->same(count($event->secret['cards']), $event->data['count'], 'nombre');
            $check->same(false, array_key_exists('cards', $event->data), 'noms absents des données publiques');
        }

        $check->same([], $table->events[0]->data, 'ordre du paquet absent des données publiques');
    },
    'Une carte au début de chaque tour, pas après une relance' => function (Checker $check) use ($summary): void {
        $table = (new Table([], [1, 3]))->setCards([1 => [], 3 => []], ['loadedDice', 'forcePush', 'cursedRoll'], []);
        $table->roll(2);
        $check->same([['rolled', 10, null, null], ['cardDrawn', 30, 'turn', 1]], $summary($table), 'tour de la place 3');
        $check->same(['loadedDice'], $table->hand(3), 'carte du dessus');
        $table->roll(6)->move(0);
        $check->same([['moved', 30, null, null]], $summary($table), 'relance : pas de pioche');
        $table->roll(2)->move(0);
        $check->same(['moved', 'cardDrawn'], $table->eventTypes(), 'tour suivant');
        $check->same(['forcePush'], $table->hand(1), 'main de la place 1');
    },
    'Main pleine (4 cartes) : pas de pioche, la carte reste dans le paquet' => function (Checker $check): void {
        $full = ['loadedDice', 'loadedDice', 'forcePush', 'cursedRoll'];
        $table = (new Table([], [1, 3]))->setCards([3 => $full], ['doubleSprint']);
        $table->roll(2);
        $check->same(['rolled'], $table->eventTypes(), 'événements');
        $check->same([$full, 1], [$table->hand(3), count($table->state->deck)], 'main et paquet');
    },
    'Paquet vide : la défausse est mélangée pour le refaire' => function (Checker $check) use ($summary): void {
        $discard = ['cursedRoll', 'forcePush', 'doubleSprint'];
        $table = (new Table([], [1, 3]))->setCards([3 => []], [], $discard);
        $table->roll(2);
        $check->same(
            [['rolled', 10, null, null], ['deckShuffled', 30, null, 3], ['cardDrawn', 30, 'turn', 1]],
            $summary($table),
            'événements',
        );
        $newDeck = $table->events[1]->replay['deck'];
        $check->same([$newDeck[0]], $table->hand(3), 'carte du dessus du nouveau paquet');
        $check->same(array_slice($newDeck, 1), array_map(fn ($c) => $c->value, $table->state->deck), 'reste du paquet');
        $check->same([], $table->state->discard, 'défausse vidée');
        $sorted = $newDeck;
        sort($sorted);
        sort($discard);
        $check->same($discard, $sorted, 'mêmes cartes');
    },
    'Paquet et défausse vides : pas de pioche' => function (Checker $check): void {
        $table = (new Table([], [1, 3]))->setCards([1 => [], 3 => []], [], []);
        $table->roll(2);
        $check->same(['rolled'], $table->eventTypes(), 'événements');
        $check->same([], $table->hand(3), 'main');
    },
    'Capture par un déplacement : une carte en plus, avec la relance' => function (Checker $check) use ($summary): void {
        // Case commune 7 : progress 7 pour la place 1, 35 pour la place 3.
        $table = (new Table([1 => [5, null, null, null], 3 => [35, null, null, null]], [1, 3]))
            ->setCards([1 => ['forcePush']], ['cursedRoll', 'loadedDice']);
        $table->roll(2)->move(0);
        $check->same([['moved', 10, null, null], ['cardDrawn', 10, 'capture', 1]], $summary($table), 'événements');
        $check->true($table->events[0]->data['extraRoll'], 'relance');
        $check->same(['forcePush', 'cursedRoll'], $table->hand(1), 'main');
        $check->same([1, 'roll'], [$table->activeSeat(), $table->step()], 'même joueur, relance');
    },
    'Capture avec une main pleine : pas de carte en plus' => function (Checker $check): void {
        $full = ['forcePush', 'forcePush', 'forcePush', 'cursedRoll'];
        $table = (new Table([1 => [5, null, null, null], 3 => [35, null, null, null]], [1, 3]))->setCards([1 => $full]);
        $table->roll(2)->move(0);
        $check->same(['moved'], $table->eventTypes(), 'événements');
        $check->same($full, $table->hand(1), 'main');
    },
    'Capture par un repoussé (Coup de bouclier, Poussée de force) : pas de carte' => function (Checker $check): void {
        // Place 1 : Chevalier en 10, Cheval en 8. Place 3 : personnage en case 11 (progress 39).
        $table = (new Table([1 => [8, 10, null, null], 3 => [39, null, null, null]], [1, 3]))->setCards([1 => []]);
        $table->power('shieldBash', 1, 3, 0);
        $check->same(['powerUsed'], $table->eventTypes(), 'Coup de bouclier');
        $check->same([['playerId' => 10, 'pawn' => 0]], $table->events[0]->data['captured'], 'capture');
        $check->same([], $table->hand(1), 'main après le Coup de bouclier');

        // Place 3 en case 10 (progress 38) : repoussée de 2 en case 8.
        $table = (new Table([1 => [8, null, null, null], 3 => [38, null, null, null]], [1, 3]))
            ->setCards([1 => ['forcePush']]);
        $table->card('forcePush', null, 3, 0);
        $check->same(['cardPlayed'], $table->eventTypes(), 'Poussée de force');
        $check->same([['playerId' => 10, 'pawn' => 0]], $table->events[0]->data['captured'], 'capture');
        $check->same([], $table->hand(1), 'main après la Poussée de force');
    },
    'Un joueur qui vient d\'être classé met sa main dans la défausse' => function (Checker $check): void {
        $table = new Table([1 => [59, 60, 60, 60]], [1, 2, 3]);
        $hand = $table->hand(1);
        $check->same(3, count($hand), 'main avant');
        $table->roll(6)->move(0);
        $check->same(['moved', 'finished', 'cardDrawn'], $table->eventTypes(), 'événements');
        $check->same([], $table->hand(1), 'main du joueur classé');
        $check->same($hand, array_map(fn ($card) => $card->value, $table->state->discard), 'défausse');
        $check->same(15, $table->cardTotal(), 'aucune carte perdue');
    },
    'Un joueur qui quitte la partie met sa main dans la défausse' => function (Checker $check): void {
        $table = (new Table())->setCards(
            [1 => ['forcePush'], 2 => ['loadedDice', 'cursedRoll'], 3 => [], 4 => []],
            [],
            ['doubleSprint'],
        );
        $table->leave(2);
        $check->same([], $table->hand(2), 'main du joueur parti');
        $discard = array_map(fn ($card) => $card->value, $table->state->discard);
        $check->same(['doubleSprint', 'loadedDice', 'cursedRoll'], $discard, 'défausse');

        // Parti pendant son tour : le suivant pioche dans la défausse mélangée.
        $table->leave(1);
        $check->same(['left', 'deckShuffled', 'cardDrawn'], $table->eventTypes(), 'événements');
        $check->same([3, 1], [$table->activeSeat(), count($table->hand(3))], 'tour de la place 3');
        $check->same(4, $table->cardTotal(), 'aucune carte perdue');
    },
];
