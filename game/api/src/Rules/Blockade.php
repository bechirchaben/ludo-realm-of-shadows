<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Les blocages : deux personnages d'un même joueur (ou plus, dans une partie
 * commencée avant cette règle, ou après un Coup de bouclier) sur une case du
 * circuit, protégée ou non.
 */
final class Blockade
{
    /**
     * Ce trajet passe-t-il par un blocage adverse, ou s'y arrête-t-il ?
     *
     * @param list<int> $path cases du trajet, vues par ce joueur
     */
    public static function isOnPath(GameState $state, PlayerState $player, array $path): bool
    {
        return self::blockedSteps($state, $player, $path) !== [];
    }

    /**
     * Étapes du trajet (leur rang dans $path, à partir de 0) qui tombent sur un
     * blocage adverse. Une case traversée deux fois (aller, puis recul) compte deux fois.
     *
     * @param list<int> $path cases du trajet, vues par ce joueur
     * @return list<int>
     */
    public static function blockedSteps(GameState $state, PlayerState $player, array $path): array
    {
        $blocked = [];

        foreach ($path as $step => $progress) {
            if (self::isOpponentBlockade($state, $player, $progress)) {
                $blocked[] = $step;
            }
        }

        return $blocked;
    }

    /**
     * Ce joueur a-t-il déjà deux autres personnages sur cette case du circuit ?
     * Celui qui se déplace ne compte pas : après un recul, il peut revenir
     * exactement d'où il vient.
     */
    public static function isFull(PlayerState $player, int $movingPawn, int $progress): bool
    {
        $square = Board::circuitSquare($player->seat, $progress);

        if ($square === null) {
            return false;
        }

        $others = array_diff($player->pawnsOnSquare($square), [$movingPawn]);

        return count($others) >= GameRules::BLOCKADE_SIZE;
    }

    /**
     * Un adversaire de ce joueur a-t-il un blocage sur cette case ?
     *
     * @param int $progress case vue par ce joueur
     */
    private static function isOpponentBlockade(GameState $state, PlayerState $player, int $progress): bool
    {
        $square = Board::circuitSquare($player->seat, $progress);

        if ($square === null) {
            return false;
        }

        foreach ($state->players as $opponent) {
            if (
                $opponent->seat !== $player->seat
                && count($opponent->pawnsOnSquare($square)) >= GameRules::BLOCKADE_SIZE
            ) {
                return true;
            }
        }

        return false;
    }
}
