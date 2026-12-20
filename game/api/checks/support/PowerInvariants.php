<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameState;

/**
 * Ce qui doit rester vrai pour les pouvoirs (Coup de bouclier, Échange, Vol), quels que
 * soient les choix des joueurs. Tout est recalculé ici case par case, sans utiliser
 * les classes du moteur : une erreur du moteur ne peut pas se cacher elle-même.
 * Numéros : 1 = Chevalier, 2 = Mage, 3 = Voleur ; la case commune vaut (14 × (place − 1) + progress) % 56.
 * La nuit (règles 34 et 35) : aucun pouvoir sur un adversaire, Coup de bouclier à l'aveugle.
 */
final class PowerInvariants
{
    private const array SAFE_SQUARES = [0, 9, 14, 23, 28, 37, 42, 51];
    private const array POWERS = ['shieldBash' => 1, 'swap' => 2, 'steal' => 3];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * Les pouvoirs proposés (turn.powers) sont exactement ceux que les règles permettent.
     */
    public function sameOptions(GameState $state): void
    {
        $actual = [];
        $blind = [];

        foreach ($state->powers() as $option) {
            if ($option->blind) {
                $blind[] = [$option->power->value, $option->pawn, $option->targets];
                continue;
            }

            foreach ($option->targets as $target) {
                $actual[] = [$option->power->value, $option->pawn, $target->playerId, $target->pawn, $target->to, $target->targetTo];
            }
        }

        $this->check->same($this->expectedOptions($state), $actual, 'pouvoirs proposés');

        // La nuit, le Coup de bouclier à l'aveugle : dès que le Chevalier est sur le circuit.
        $turn = $state->turn;
        $canBash = $turn !== null && BoardModel::isNight($state) && $turn->step->value === 'roll'
            && !$turn->hasRolled && !$turn->powerUsed && $this->isOnCircuit($state->players[$turn->seat]->pawns[1])
            && $state->players[$turn->seat]->cooldowns[1] === 0;
        $this->check->same($canBash ? [['shieldBash', 1, []]] : [], $blind, "Coup de bouclier à l'aveugle proposé");
    }

    /**
     * Résultat attendu d'un pouvoir du joueur actif : [position de celui qui
     * l'utilise, position de la cible], ou null s'il doit être refusé.
     *
     * @return array{int, int}|null
     */
    public function expectedResult(GameState $state, string $power, int $pawn, int $targetSeat, int $targetPawn): ?array
    {
        $turn = $state->turn;
        $seat = $turn->seat;
        $target = $state->players[$targetSeat] ?? null;
        $from = $state->players[$seat]->pawns[$pawn] ?? null;
        $targetFrom = $target?->pawns[$targetPawn] ?? null;

        if (
            $turn->step->value !== 'roll' || $turn->hasRolled || $turn->powerUsed
            || (self::POWERS[$power] ?? null) !== $pawn || $state->players[$seat]->cooldowns[$pawn] > 0 || $target === null || $target->left
            || !$this->isOnCircuit($from) || !$this->isOnCircuit($targetFrom)
            || ($targetSeat === $seat && $targetPawn === $pawn)
        ) {
            return null;
        }

        $square = $this->square($seat, $from);
        $targetSquare = $this->square($targetSeat, $targetFrom);
        $distance = min(abs($square - $targetSquare), 56 - abs($square - $targetSquare));
        $isOpponent = $targetSeat !== $seat;

        // La nuit, aucun pouvoir ne vise un adversaire, et le Coup de bouclier n'a pas de cible.
        if (BoardModel::isNight($state) && ($isOpponent || $power === 'shieldBash')) {
            return null;
        }

        if ($isOpponent && (in_array($targetSquare, self::SAFE_SQUARES, true) || $this->isShielded($state, $targetSeat, $targetPawn))) {
            return null;
        }

        if ($power === 'shieldBash') {
            return $isOpponent && $distance === 1 ? [$from, max(0, $targetFrom - 3)] : null;
        }

        // Vol : à 4 cases ou moins, volé avec au moins une carte (main pleine permise, règle 39).
        if ($power === 'steal') {
            $canSteal = $isOpponent && $distance <= 4 && $target->hand !== [];

            return $canSteal ? [$from, $targetFrom] : null;
        }

        // Échange : le pas (de -10 à 10, jamais 0) qui mène le Mage sur la case de la cible.
        foreach (range(-10, 10) as $step) {
            if ($step !== 0 && ($square + $step + 56) % 56 === $targetSquare) {
                return $this->swapResult($state, $seat, $targetSeat, $targetPawn, $from + $step, $targetFrom - $step);
            }
        }

        return null;
    }

    /**
     * Captures attendues quand la cible d'un Coup de bouclier arrive en $targetTo :
     * [capturés, Chevaliers qui résistent], dans l'ordre des places puis des personnages.
     *
     * @return array{list<array{playerId: int, pawn: int}>, list<array{playerId: int, pawn: int}>}
     */
    public function expectedEncounters(GameState $state, int $targetSeat, int $targetTo): array
    {
        $encounters = [[], []];
        $square = $this->square($targetSeat, $targetTo);

        foreach ($state->players as $seat => $player) {
            foreach ($player->pawns as $pawn => $progress) {
                if (
                    $seat !== $targetSeat
                    && !in_array($square, self::SAFE_SQUARES, true)
                    && $this->isOnCircuit($progress)
                    && $this->square($seat, $progress) === $square
                ) {
                    $encounters[(int) ($pawn === 1)][] = ['playerId' => $player->id, 'pawn' => $pawn];
                }
            }
        }

        return $encounters;
    }

    /**
     * Aucune pile ne grandit au-delà de 2, sauf sur la case où un Coup de bouclier
     * vient de renvoyer la cible ($allowed : [place, case]).
     *
     * @param array{int, int}|null $allowed
     */
    public function noPileGrows(GameState $before, GameState $after, ?array $allowed = null): void
    {
        foreach ($after->players as $seat => $player) {
            $previous = $this->countBySquare($before, $seat);

            foreach ($this->countBySquare($after, $seat) as $square => $count) {
                $isAllowed = $allowed === [$seat, $square];
                $this->check->true($count <= max(2, $previous[$square] ?? 0) || $isAllowed, "pile de la place $seat en case $square");
            }
        }
    }

    /**
     * @return list<array{string, int, int, int, int, int}>
     */
    private function expectedOptions(GameState $state): array
    {
        $expected = [];

        if ($state->turn === null) {
            return $expected;
        }

        foreach (self::POWERS as $power => $pawn) {
            foreach ($state->players as $targetSeat => $target) {
                foreach (array_keys($target->pawns) as $targetPawn) {
                    $result = $this->expectedResult($state, $power, $pawn, $targetSeat, $targetPawn);

                    // Vol : seulement le premier personnage à portée de chaque joueur.
                    $alreadyTargeted = $power === 'steal' && in_array($target->id, array_column(
                        array_filter($expected, fn (array $option) => $option[0] === 'steal'),
                        2,
                    ), true);

                    if ($result !== null && !$alreadyTargeted) {
                        $expected[] = [$power, $pawn, $target->id, $targetPawn, ...$result];
                    }
                }
            }
        }

        return $expected;
    }

    /**
     * @return array{int, int}|null
     */
    private function swapResult(GameState $state, int $seat, int $targetSeat, int $targetPawn, int $to, int $targetTo): ?array
    {
        if ($to < 0 || $to > 54 || $targetTo < 0 || $targetTo > 54) {
            return null;
        }

        // On fait l'échange sur une copie des positions, puis on compte.
        $pawns = array_map(fn ($player) => $player->pawns, $state->players);
        $pawns[$seat][2] = $to;
        $pawns[$targetSeat][$targetPawn] = $targetTo;

        foreach ([[$seat, $to], [$targetSeat, $targetTo]] as [$owner, $progress]) {
            $square = $this->square($owner, $progress);
            $count = count(array_filter($pawns[$owner], fn (?int $p) => $this->isOnCircuit($p) && $this->square($owner, $p) === $square));

            if ($count > 2) {
                return null;
            }
        }

        return [$to, $targetTo];
    }

    private function isShielded(GameState $state, int $seat, int $pawn): bool
    {
        $mage = $state->players[$seat]->pawns[2];
        $progress = $state->players[$seat]->pawns[$pawn];

        if (!$this->isOnCircuit($mage) || !$this->isOnCircuit($progress)) {
            return false;
        }

        $mageSquare = $this->square($seat, $mage);
        $gap = abs($mageSquare - $this->square($seat, $progress));

        return in_array($mageSquare, self::SAFE_SQUARES, true) && min($gap, 56 - $gap) <= 3;
    }

    /**
     * @return array<int, int> nombre de personnages de cette place sur chaque case du circuit
     */
    private function countBySquare(GameState $state, int $seat): array
    {
        $counts = [];

        foreach ($state->players[$seat]->pawns as $progress) {
            if ($this->isOnCircuit($progress)) {
                $square = $this->square($seat, $progress);
                $counts[$square] = ($counts[$square] ?? 0) + 1;
            }
        }

        return $counts;
    }

    private function isOnCircuit(?int $progress): bool
    {
        return $progress !== null && $progress <= 54;
    }

    private function square(int $seat, int $progress): int
    {
        return (14 * ($seat - 1) + $progress) % 56;
    }
}
