<?php

declare(strict_types=1);

namespace Ludo\Game;

/**
 * L'heure du serveur : la seule qui compte pour le minuteur.
 */
final class Clock
{
    /**
     * Millisecondes écoulées depuis le 1er janvier 1970.
     */
    public static function nowMs(): int
    {
        return (int) (microtime(true) * 1000);
    }
}
