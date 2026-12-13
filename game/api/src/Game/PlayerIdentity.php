<?php

declare(strict_types=1);

namespace Ludo\Game;

/**
 * Qui fait la demande : toujours lu à partir du jeton, jamais du corps.
 */
final class PlayerIdentity
{
    public function __construct(
        public readonly int $playerId,
        public readonly int $gameId,
    ) {
    }
}
