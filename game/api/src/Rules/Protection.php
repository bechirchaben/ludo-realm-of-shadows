<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Powers\ArcaneShield;

/**
 * Un personnage adverse qu'on ne peut pas viser (pouvoir ou Poussée de force) :
 * posé sur une case protégée, ou protégé par la Protection arcanique de son Mage.
 */
final class Protection
{
    /**
     * Raison du refus, ou null si ce personnage du circuit peut être visé.
     *
     * @param string $attackers ce qui vise, pour le message (« les pouvoirs adverses »)
     */
    public static function reason(PlayerState $target, int $pawn, string $attackers): ?string
    {
        if (Board::isSafeSquare(Board::circuitSquare($target->seat, $target->pawns[$pawn]))) {
            return "Le personnage visé est sur une case protégée : $attackers ne peuvent pas le viser.";
        }

        if (ArcaneShield::covers($target, $pawn)) {
            return 'Le personnage visé est protégé par la Protection arcanique de son Mage.';
        }

        return null;
    }
}
