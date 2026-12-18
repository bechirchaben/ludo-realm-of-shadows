<?php

declare(strict_types=1);

namespace Ludo\Rules\Traps;

use Ludo\Rules\Cards\Card;

/**
 * Un piège posé sur le plateau (règles 24 à 28) : qui l'a posé, quelle carte, sur
 * quelle case du circuit commun. Il est secret : seul son poseur le voit, jusqu'à
 * ce qu'il se déclenche.
 */
final class Trap
{
    /**
     * @param int $ownerId joueur qui l'a posé
     * @param Card $card Card::PitTrap ou Card::SpikeTrap
     * @param int $square case du circuit commun (0 à 55)
     */
    public function __construct(
        public readonly int $ownerId,
        public readonly Card $card,
        public readonly int $square,
    ) {
    }

    /**
     * Une Fosse piégée arrête le tour de sa victime (règle 27).
     */
    public function endsTurn(): bool
    {
        return $this->card === Card::PitTrap;
    }
}
