<?php

declare(strict_types=1);

namespace Ludo\Game;

use Ludo\Rules\GameState;

/**
 * Une partie telle qu'elle est enregistrée : son identité, sa version, son état.
 */
final class GameRecord
{
    public function __construct(
        public readonly int $id,
        public readonly string $code,
        public readonly int $version,
        public readonly GameState $state,
        /** Partie créée par « Relancer », null tant que personne ne l'a demandé. */
        public readonly ?int $nextGameId,
    ) {
    }
}
