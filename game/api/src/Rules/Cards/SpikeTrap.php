<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\GameRules;
use Ludo\Rules\PlayerState;

/**
 * Case à pics (spikeTrap, 2 cartes, règles 24 à 27) : posée en secret sur une case
 * du circuit. Le personnage adverse qui s'y arrête à la fin d'un déplacement recule
 * de 5 cases sur son propre parcours (jamais derrière sa case de départ), en
 * passant par-dessus tout, sans capturer personne. Une relance gagnée par ce
 * déplacement est gardée.
 *
 * La pose est dans Traps/TrapPlacement, le déclenchement dans Traps/TrapTrigger.
 */
final class SpikeTrap
{
    /**
     * Fait reculer le personnage piégé. Il peut finir sur une case occupée (une pile
     * de 3 alliés est alors possible) : personne n'est capturé.
     *
     * @return int position du personnage piégé après le recul
     */
    public static function spring(PlayerState $victim, int $pawn): int
    {
        $victim->pawns[$pawn] = max(GameRules::START, $victim->pawns[$pawn] - GameRules::SPIKE_TRAP_DISTANCE);

        return $victim->pawns[$pawn];
    }
}
