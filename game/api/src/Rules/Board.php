<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Géométrie du parcours : où va un personnage, et sur quelle case du circuit.
 *
 * progress : null = écurie · 0 à 50 = circuit · 51 à 55 = couloir (cases 1 à 5) ·
 * 56 = arrivé (case 6). La case 50 est celle « devant le couloir ».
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

        // Dans le couloir : une seule case à la fois, avec la bonne face.
        if ($progress >= GameRules::FIRST_LANE) {
            return $face === self::faceToAdvance($progress) ? $progress + 1 : null;
        }

        // Trop loin : il va jusque devant le couloir, puis recule du reste.
        if (self::bounces($progress, $face)) {
            $tooMany = $progress + $face - GameRules::LAST_CIRCUIT;

            return GameRules::LAST_CIRCUIT - $tooMany;
        }

        return $progress + $face;
    }

    /**
     * Ce déplacement se termine-t-il par un recul ? Oui si la face mène plus loin
     * que la case 1 du couloir, pour un personnage qui est encore sur le circuit.
     * Juste devant le couloir (50), seul un 1 fait entrer : sinon il recule de
     * toute la face.
     */
    public static function bounces(?int $progress, int $face): bool
    {
        return $progress !== null
            && $progress < GameRules::FIRST_LANE
            && $progress + $face > GameRules::FIRST_LANE;
    }

    /**
     * Seule face qui fait bouger un personnage du couloir : le numéro de la case
     * suivante (2 à 5, puis 6 pour arriver). Null s'il n'est pas dans le couloir.
     */
    public static function faceToAdvance(?int $progress): ?int
    {
        if ($progress === null || $progress < GameRules::FIRST_LANE || $progress === GameRules::HOME) {
            return null;
        }

        return $progress + 1 - GameRules::LAST_CIRCUIT;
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
