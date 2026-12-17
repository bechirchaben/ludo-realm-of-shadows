<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Board;
use Ludo\Rules\GameRules;
use Ludo\Rules\PlayerState;

/**
 * Protection arcanique du Mage (automatique) : posé sur une case protégée (un
 * départ ou une étoile), il protège les personnages de SON joueur à 3 cases ou
 * moins, lui compris. Les pouvoirs adverses ne peuvent pas les viser. Elle ne
 * protège pas d'une capture par un déplacement.
 */
final class ArcaneShield
{
    /**
     * Ce personnage est-il protégé par le Mage de son joueur ?
     */
    public static function covers(PlayerState $player, int $pawn): bool
    {
        $mageSquare = Board::circuitSquare($player->seat, $player->pawns[GameRules::MAGE] ?? null);
        $square = Board::circuitSquare($player->seat, $player->pawns[$pawn] ?? null);

        return $mageSquare !== null
            && $square !== null
            && Board::isSafeSquare($mageSquare)
            && Board::distance($mageSquare, $square) <= GameRules::ARCANE_SHIELD_RANGE;
    }
}
