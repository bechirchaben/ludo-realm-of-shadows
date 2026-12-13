<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Géométrie du parcours : où va un personnage, et sur quelle case du circuit.
 *
 * progress : null = écurie · 0 à 50 = circuit · 51 à 55 = couloir · 56 = arrivé.
 */
final class Board
{
    /**
     * Case atteinte avec cette face, ou null si le personnage ne peut pas bouger.
     */
    public static function destination(?int $progress, int $face): ?int
    {
        if ($progress === null) {
            return $face === GameRules::EXIT_FACE ? GameRules::START : null;
        }

        // Circuit, couloir et arrivée se suivent : une simple addition suffit.
        // Un personnage déjà arrivé (56) dépasse forcément : il ne bouge plus.
        $target = $progress + $face;

        return $target <= GameRules::HOME ? $target : null;
    }

    /**
     * Numéro de la case sur le circuit commun (0 à 51), ou null en dehors du
     * circuit (écurie, couloir, arrivée). Le départ de la place n est la case
     * 13 × (n - 1).
     */
    public static function circuitSquare(int $seat, ?int $progress): ?int
    {
        if ($progress === null || $progress > GameRules::LAST_CIRCUIT) {
            return null;
        }

        $start = GameRules::SQUARES_BETWEEN_STARTS * ($seat - 1);

        return ($start + $progress) % GameRules::CIRCUIT_LENGTH;
    }

    public static function isSafeSquare(int $square): bool
    {
        return in_array($square, GameRules::SAFE_SQUARES, true);
    }
}
