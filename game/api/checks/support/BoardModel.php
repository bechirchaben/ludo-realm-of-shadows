<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\Board;
use Ludo\Rules\GameState;

/**
 * Le plateau recalculé à part, pas à pas, pour les vérifications : trajets,
 * blocages, nuit. Il n'utilise pas les règles du moteur (seulement la géométrie de
 * Board) : une erreur du moteur ne peut donc pas se cacher elle-même.
 */
final class BoardModel
{
    /**
     * La nuit d'après le numéro du tour complet : dans chaque cycle de 7, les 2
     * derniers (règle 30). Calculé ici sans RoundClock.
     */
    public static function isNight(GameState $state): bool
    {
        return $state->clock !== null && ($state->clock->round - 1) % 7 >= 5;
    }

    /**
     * Trajet pas à pas : en 54 avec plus d'un pas à faire, il fait demi-tour.
     *
     * @return list<int>
     */
    public static function walk(?int $from, int $steps): array
    {
        if ($from === null) {
            return [0];
        }

        if ($from >= 55) {
            return [$from + 1];
        }

        $path = [];
        $direction = $from === 54 && $steps > 1 ? -1 : 1;

        for ($position = $from; $steps > 0; $steps--) {
            $position += $direction;
            $path[] = $position;

            if ($position === 54 && $steps - 1 > 1) {
                $direction = -1;
            }
        }

        return $path;
    }

    /**
     * Le personnage $pawn du joueur actif peut-il suivre ce trajet ? Sans saut :
     * aucun blocage adverse (la nuit, ils ne comptent pas). Avec : exactement un, pas
     * sur la case d'arrivée. Dans les deux cas, moins de deux alliés sur la case
     * d'arrivée (lui-même ne compte pas : après un recul, il peut revenir d'où il vient).
     *
     * @param list<int> $path
     */
    public static function isFree(GameState $before, int $pawn, array $path, bool $jump): bool
    {
        $seat = $before->turn->seat;
        $square = Board::circuitSquare($seat, end($path));
        $allies = $square === null ? 0 : count(array_filter(
            $before->players[$seat]->pawns,
            fn (?int $progress, int $ally) => $ally !== $pawn && Board::circuitSquare($seat, $progress) === $square,
            ARRAY_FILTER_USE_BOTH,
        ));
        $blocked = self::blockedSteps($before, $seat, $path);
        $isPassable = $jump ? count($blocked) === 1 && $blocked[0] < count($path) - 1 : $blocked === [];

        return $isPassable && $allies < 2;
    }

    /**
     * Rang des étapes du trajet qui tombent sur un blocage d'un autre joueur. La
     * nuit, aucun : un blocage adverse ne bloque pas (règle 32).
     *
     * @param list<int> $path
     * @return list<int>
     */
    public static function blockedSteps(GameState $state, int $seat, array $path): array
    {
        $blocked = [];

        foreach (self::isNight($state) ? [] : $path as $step => $progress) {
            $square = Board::circuitSquare($seat, $progress);

            foreach (array_keys($state->players) as $other) {
                $count = $square === null ? 0 : self::countBySquare($state, $other)[$square] ?? 0;

                if ($other !== $seat && $count >= 2) {
                    $blocked[] = $step;
                    break;
                }
            }
        }

        return $blocked;
    }

    /**
     * @return array<int, int> nombre de personnages de cette place sur chaque case du circuit
     */
    public static function countBySquare(GameState $state, int $seat): array
    {
        $counts = [];

        foreach ($state->players[$seat]->pawns as $progress) {
            $square = Board::circuitSquare($seat, $progress);

            if ($square !== null) {
                $counts[$square] = ($counts[$square] ?? 0) + 1;
            }
        }

        return $counts;
    }
}
