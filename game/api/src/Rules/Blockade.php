<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Les blocages : deux personnages d'un même joueur (ou plus, dans une partie
 * commencée avant cette règle) sur une case du circuit, protégée ou non.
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
        foreach ($path as $progress) {
            $square = Board::circuitSquare($player->seat, $progress);

            foreach ($state->players as $opponent) {
                if (
                    $square !== null
                    && $opponent->seat !== $player->seat
                    && count($opponent->pawnsOnSquare($square)) >= GameRules::BLOCKADE_SIZE
                ) {
                    return true;
                }
            }
        }

        return false;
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
}
