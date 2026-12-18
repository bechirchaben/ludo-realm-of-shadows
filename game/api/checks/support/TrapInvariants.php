<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Game\GameRecord;
use Ludo\Game\GameView;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;

/**
 * Ce qui doit rester vrai pour les pièges (règles 24 à 29), quels que soient les
 * choix des joueurs. Le déclenchement attendu est recalculé ici, sans les classes
 * du moteur. Case commune = (14 × (place − 1) + progress) % 56 ; personnage 3 = Voleur.
 */
final class TrapInvariants
{
    private const array SAFE_SQUARES = [0, 9, 14, 23, 28, 37, 42, 51];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * Un piège au plus par case, jamais sur une case protégée, posé par un joueur
     * encore en jeu ; le joueur qui a la main n'a jamais un tour à sauter.
     */
    public function trapsKept(GameState $state): void
    {
        $squares = array_map(fn ($trap) => $trap->square, $state->traps);
        $this->check->same(count($squares), count(array_unique($squares)), 'un piège par case au plus');

        foreach ($state->traps as $trap) {
            $this->check->true($trap->card->isTrap(), 'un piège est une Fosse ou une Case à pics');
            $isFree = $trap->square >= 0 && $trap->square <= 55 && !in_array($trap->square, self::SAFE_SQUARES, true);
            $this->check->true($isFree, "piège en case {$trap->square} : case du circuit non protégée");
            $owner = $this->player($state, $trap->ownerId);
            $isPlaying = $state->status->value === 'playing';
            $this->check->true(!$isPlaying || ($owner !== null && $owner->rank === null), 'poseur encore en jeu');
        }

        $this->check->true($state->turn === null || !$state->activePlayer()->skipNext, 'le joueur actif joue son tour');
    }

    /**
     * Après un déplacement : le piège qui devait se déclencher l'a fait, avec le bon
     * effet, et aucun autre. Renvoie la carte du piège déclenché, ou null.
     *
     * @param GameState $before état juste avant le déplacement
     */
    public function afterMove(GameState $before, Table $table): ?string
    {
        $moved = $table->events[0]->data;
        $seat = $before->turn->seat;
        $to = $moved['to'];
        $square = $to <= 54 ? (14 * ($seat - 1) + $to) % 56 : null;
        $expected = null;

        foreach ($before->traps as $trap) {
            if ($trap->square === $square && $trap->ownerId !== $seat * 10 && $moved['pawn'] !== 3) {
                $expected = $trap;
            }
        }

        $types = $table->eventTypes();
        $sprung = array_keys($types, 'trapTriggered', true);

        if ($expected === null) {
            $this->check->same([], $sprung, 'aucun piège déclenché');

            return null;
        }

        $this->check->same(1, count($sprung), 'un piège déclenché');
        // Juste après le déplacement et sa carte de capture (et le mélange qui la précède).
        $earlier = array_slice($table->events, 1, $sprung[0] - 1);
        $this->check->true(array_reduce($earlier, fn (bool $ok, GameEvent $e) => $ok && (
            $e->type->value === 'deckShuffled' || ($e->data['reason'] ?? null) === 'capture'
        ), true), 'piège après le déplacement et la carte de capture');

        $isPit = $expected->card->value === 'pitTrap';
        $toAfter = $isPit ? $to : max(0, $to - 5);
        $event = $table->events[$sprung[0]];
        $this->check->same([$seat * 10, [], []], [$event->playerId, $event->secret, $event->readers], 'piège visible de tous');
        $this->check->same([
            'ownerId' => $expected->ownerId, 'card' => $expected->card->value, 'square' => $square,
            'pawn' => $moved['pawn'], 'from' => $to, 'to' => $toAfter, 'turnLost' => $isPit,
        ], $event->data, 'piège déclenché');

        $after = $table->state;
        $this->check->true(!in_array($expected, $after->traps, true), 'piège retiré du plateau');
        $this->check->same($toAfter, $after->players[$seat]->pawns[$moved['pawn']], 'position après le piège');

        if ($isPit) {
            // Son prochain tour est sauté : plus tard, ou tout de suite si c'était le
            // tour en plus d'un Sprint double.
            $skippedNow = in_array([$seat * 10, 'turnSkipped'], $this->summary($table->events), true);
            $this->check->same(!$skippedNow, $after->players[$seat]->skipNext, 'Fosse : prochain tour sauté');
            $this->check->true($after->turn === null || $after->turn->seat !== $seat || !$after->turn->hasRolled, 'Fosse : tour arrêté');
        }

        return $expected->card->value;
    }

    /**
     * Les tours sautés de cette action : seulement des joueurs tombés dans une
     * Fosse, une fois chacun, sans pioche pour eux ; leur skipNext est remis à faux.
     *
     * @return int nombre de tours sautés
     */
    public function skips(GameState $before, Table $table): int
    {
        $skipped = [];

        foreach ($table->events as $event) {
            if ($event->type->value === 'turnSkipped') {
                $id = $event->playerId;
                $fellNow = in_array([$id, 'trapTriggered'], $this->summary($table->events), true);
                $this->check->true($this->player($before, $id)->skipNext || $fellNow, 'tour sauté après une Fosse');
                $this->check->same(false, $this->player($table->state, $id)->skipNext, 'tour sauté une seule fois');
                $skipped[] = $id;
            }
        }

        $this->check->same(count($skipped), count(array_unique($skipped)), 'un tour sauté par joueur au plus');

        return count($skipped);
    }

    /**
     * Ce que voit chaque joueur ne dépend jamais des pièges des autres : sa vue est
     * la même si on les retire du plateau. Ses propres pièges sont rangés par case.
     */
    public function noLeak(GameState $state): void
    {
        $view = new GameView();

        foreach ($state->players as $seat => $player) {
            $own = array_values(array_filter($state->traps, fn ($trap) => $trap->ownerId === $player->id));

            if ($player->left) {
                continue;
            }

            $seen = $view->build(new GameRecord(1, 'ESSAI', 1, $state, null), $player->id, 0);

            // Sans piège d'un autre joueur, rien à comparer : on évite ce calcul.
            if (count($own) < count($state->traps)) {
                $withoutOthers = $state->copy();
                $withoutOthers->traps = $own;
                $this->check->same(
                    $view->build(new GameRecord(1, 'ESSAI', 1, $withoutOthers, null), $player->id, 0),
                    $seen,
                    "la place $seat ne voit rien des pièges des autres",
                );
            }

            usort($own, fn ($a, $b) => $a->square <=> $b->square);
            $expected = array_map(fn ($trap) => ['card' => $trap->card->value, 'square' => $trap->square], $own);
            $this->check->same($state->status->value === 'playing' ? $expected : [], $seen['traps'], "pièges de la place $seat");
        }
    }

    /**
     * @param list<GameEvent> $events
     * @return list<array{int, string}> [joueur, type] de chaque événement
     */
    private function summary(array $events): array
    {
        return array_map(fn (GameEvent $event) => [$event->playerId, $event->type->value], $events);
    }

    private function player(GameState $state, int $playerId): ?PlayerState
    {
        foreach ($state->players as $player) {
            if ($player->id === $playerId) {
                return $player;
            }
        }

        return null;
    }
}
