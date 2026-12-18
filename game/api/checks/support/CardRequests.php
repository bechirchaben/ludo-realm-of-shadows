<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameState;
use Random\Randomizer;

/**
 * Demandes de carte pour les simulations : une demande est la liste des paramètres
 * de Table::card(), [nom, face, place visée, personnage visé, case].
 */
final class CardRequests
{
    private const array NAMES = ['loadedDice', 'doubleSprint', 'cursedRoll', 'forcePush', 'pitTrap', 'spikeTrap'];

    public function __construct(private readonly Checker $check, private readonly PowerInvariants $powers)
    {
    }

    /**
     * Une carte proposée (turn.cards), tirée au hasard. Pour un piège, une case
     * proposée sans piège caché d'un autre joueur : la pose doit réussir.
     *
     * @return array{string, int|null, int|null, int|null, int|null}
     */
    public function proposed(GameState $state, Randomizer $random): array
    {
        $options = $state->cards();
        $option = $options[$random->getInt(0, count($options) - 1)];
        $target = $option->targets === [] ? null : $option->targets[$random->getInt(0, count($option->targets) - 1)];
        $face = $option->faces === [] ? null : $option->faces[$random->getInt(0, count($option->faces) - 1)];
        $squares = array_values(array_diff($option->squares, $this->trapSquares($state)));
        $square = $squares === [] ? null : $squares[$random->getInt(0, count($squares) - 1)];
        $seat = $target === null ? null : intdiv($target->playerId, 10);

        return [$option->card->value, $face, $seat, $target?->pawn, $square];
    }

    /**
     * Une demande au hasard, souvent illégale. Pour un piège : une case au hasard,
     * ou celle d'un piège déjà posé (le sien ou celui d'un autre).
     *
     * @return array{string, int|null, int|null, int|null, int|null}
     */
    public function random(GameState $state, Randomizer $random): array
    {
        $name = self::NAMES[$random->getInt(0, count(self::NAMES) - 1)];
        $face = $random->getInt(-1, 7);
        [$seat, $pawn] = [$random->getInt(1, 4), $random->getInt(0, 3)];
        $placed = array_map(fn ($trap) => $trap->square, $state->traps);
        $square = $placed !== [] && $random->getInt(0, 1) === 0
            ? $placed[$random->getInt(0, count($placed) - 1)]
            : $random->getInt(-1, 56);

        return match ($name) {
            'loadedDice' => [$name, $face, null, null, null],
            'doubleSprint' => [$name, null, null, null, null],
            'cursedRoll' => [$name, null, $seat, null, null],
            'forcePush' => [$name, null, $seat, $pawn, null],
            'pitTrap', 'spikeTrap' => [$name, null, null, null, $square],
        };
    }

    /**
     * Cette demande doit-elle être acceptée ? Si elle fait partie des cartes
     * proposées, et pour un piège, si aucun autre joueur n'a caché un piège sur la case.
     */
    public function isAccepted(GameState $state, array $request): bool
    {
        [$name, $face, $seat, $pawn, $square] = $request;

        foreach ($state->cards() as $option) {
            if ($option->card->value !== $name) {
                continue;
            }

            foreach ($option->targets as $target) {
                if ([$target->playerId, $target->pawn] === [$seat * 10, $pawn] || ($pawn === null && $target->playerId === $seat * 10)) {
                    return true;
                }
            }

            $isTrap = in_array($name, ['pitTrap', 'spikeTrap'], true);
            $isHidden = in_array($square, $this->trapSquares($state), true);

            return in_array($face, $option->faces, true) || $name === 'doubleSprint'
                || ($isTrap && in_array($square, $option->squares, true) && !$isHidden);
        }

        return false;
    }

    /**
     * Vérifie la carte qui vient d'être jouée : un piège est posé (secret), une
     * autre carte part à la défausse et fait son effet.
     */
    public function checkPlayed(GameState $before, Table $table, array $request): void
    {
        [$name, $face, $targetSeat, $targetPawn, $square] = $request;
        $seat = $before->turn->seat;
        $after = $table->state;
        $isTrap = in_array($name, ['pitTrap', 'spikeTrap'], true);
        $type = $isTrap ? 'trapSet' : 'cardPlayed';
        $this->check->same([[$type, $seat * 10]], array_map(fn ($e) => [$e->type->value, $e->playerId], $table->events), 'événement');

        $hand = array_map(fn ($card) => $card->value, $before->players[$seat]->hand);
        array_splice($hand, array_search($name, $hand, true), 1);
        $this->check->same($hand, $table->hand($seat), 'main');
        $this->check->same(
            [$before->turn->step, $before->turn->deadlineMs, false, true],
            [$after->turn->step, $after->turn->deadlineMs, $after->turn->hasRolled, $after->turn->cardPlayed],
            'tour après la carte',
        );

        if ($isTrap) {
            // Ni défausse ni paquet : la carte est sur le plateau, connue du seul poseur.
            $event = $table->events[0];
            $this->check->same([$before->discard, $before->deck], [$after->discard, $after->deck], 'piège : ni défausse ni paquet');
            $this->check->same([[], ['card' => $name, 'square' => $square], [$seat * 10]], [$event->data, $event->secret, $event->readers], 'pose secrète');
            $last = end($after->traps);
            $this->check->same([$seat * 10, $name, $square], [$last->ownerId, $last->card->value, $last->square], 'piège posé');
            $this->check->same(count($before->traps) + 1, count($after->traps), 'un piège de plus');

            return;
        }

        $this->check->same([...$before->discard, end($after->discard)], $after->discard, 'défausse');
        $this->check->same($name, end($after->discard)->value, 'carte défaussée');

        match ($name) {
            'loadedDice' => $this->check->same([$face, false], [$after->turn->loadedFace, $after->players[$seat]->cursed], 'Dé pipé'),
            'doubleSprint' => $this->check->true($after->turn->sprintPending, 'Sprint double en attente'),
            'cursedRoll' => $this->check->true($after->players[$targetSeat]->cursed, 'adversaire maudit'),
            'forcePush' => (function () use ($before, $after, $table, $targetSeat, $targetPawn): void {
                $targetTo = max(0, $before->players[$targetSeat]->pawns[$targetPawn] - 2);
                $this->check->same($targetTo, $after->players[$targetSeat]->pawns[$targetPawn], 'recul de 2');
                $data = $table->events[0]->data;
                $encounters = $this->powers->expectedEncounters($before, $targetSeat, $targetTo);
                $this->check->same($encounters, [$data['captured'], $data['resisted']], 'captures');
            })(),
        };
    }

    /**
     * Cases des pièges posés par les AUTRES joueurs que le joueur actif.
     *
     * @return list<int>
     */
    private function trapSquares(GameState $state): array
    {
        $others = array_filter($state->traps, fn ($trap) => $trap->ownerId !== $state->turn?->seat * 10);

        return array_values(array_map(fn ($trap) => $trap->square, $others));
    }
}
