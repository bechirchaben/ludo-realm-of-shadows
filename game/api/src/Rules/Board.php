<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Géométrie du parcours : par où passe un personnage, et sur quelle case du
 * circuit. Les autres personnages (blocages, captures) ne sont pas vus ici.
 *
 * progress : null = écurie · 0 à 54 = circuit · 55 à 59 = couloir (cases 1 à 5) ·
 * 60 = arrivé (case 6). La case 54 est celle « devant le couloir ».
 */
final class Board
{
    /**
     * Cases parcourues avec cette face, l'une après l'autre : la dernière est la
     * case d'arrivée. Liste vide si la face ne permet pas de bouger.
     *
     * @return list<int>
     */
    public static function path(?int $progress, int $face): array
    {
        if ($progress === null) {
            return $face === GameRules::EXIT_FACE ? [GameRules::START] : [];
        }

        // Dans le couloir : une seule case à la fois, avec la bonne face.
        if ($progress >= GameRules::FIRST_LANE) {
            return $face === self::faceToAdvance($progress) ? [$progress + 1] : [];
        }

        if (!self::bounces($progress, $face)) {
            return range($progress + 1, $progress + $face);
        }

        // Trop loin : il va jusque devant le couloir, puis recule du reste.
        $tooMany = $progress + $face - GameRules::LAST_CIRCUIT;
        $forward = array_slice(range($progress, GameRules::LAST_CIRCUIT), 1);
        $backward = range(GameRules::LAST_CIRCUIT - 1, GameRules::LAST_CIRCUIT - $tooMany);

        return [...$forward, ...$backward];
    }

    /**
     * Ce déplacement se termine-t-il par un recul ? Oui si la face mène plus loin
     * que la case 1 du couloir, pour un personnage qui est encore sur le circuit.
     * Juste devant le couloir (54), seul un 1 fait entrer : sinon il recule de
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
     * Numéro de la case sur le circuit commun (0 à 55), ou null en dehors du
     * circuit (écurie, couloir, arrivée). Le départ de la place n est la case
     * 14 × (n - 1).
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

    /**
     * Le personnage est-il sur le circuit (ni à l'écurie, ni dans le couloir, ni arrivé) ?
     */
    public static function isOnCircuit(?int $progress): bool
    {
        return $progress !== null && $progress <= GameRules::LAST_CIRCUIT;
    }

    /**
     * Chemin le plus court d'une case du circuit commun à une autre, en cases :
     * positif vers l'avant (sens du jeu), négatif vers l'arrière, de -27 à 28.
     */
    public static function offset(int $fromSquare, int $toSquare): int
    {
        $half = intdiv(GameRules::CIRCUIT_LENGTH, 2);
        $forward = ($toSquare - $fromSquare + GameRules::CIRCUIT_LENGTH) % GameRules::CIRCUIT_LENGTH;

        return $forward <= $half ? $forward : $forward - GameRules::CIRCUIT_LENGTH;
    }

    /**
     * Distance entre deux cases du circuit commun, dans le sens le plus court (0 à 28).
     */
    public static function distance(int $squareA, int $squareB): int
    {
        return abs(self::offset($squareA, $squareB));
    }
}
