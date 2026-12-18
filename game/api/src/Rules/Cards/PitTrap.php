<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\PlayerState;

/**
 * Fosse piégée (pitTrap, 2 cartes, règles 24 à 27) : posée en secret sur une case du
 * circuit. L'adversaire qui s'y arrête à la fin d'un déplacement perd la suite de
 * son tour (pas de relance, même après un 6 ou une capture) et son prochain tour
 * est sauté. Son personnage ne bouge pas.
 *
 * La pose est dans Traps/TrapPlacement, le déclenchement dans Traps/TrapTrigger.
 */
final class PitTrap
{
    /**
     * Applique l'effet à la victime. Le moteur arrête son tour (voir GameEngine),
     * et TurnCycle sautera son prochain tour.
     *
     * @return int position du personnage piégé après l'effet : la même
     */
    public static function spring(PlayerState $victim, int $pawn): int
    {
        $victim->skipNext = true;

        return $victim->pawns[$pawn];
    }
}
