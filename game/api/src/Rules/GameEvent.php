<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Quelque chose qui s'est passé dans la partie (pour l'historique et les animations).
 */
final class GameEvent
{
    /**
     * @param array<string, mixed> $data champs propres à ce type d'événement
     */
    public function __construct(
        public readonly EventType $type,
        public readonly int $playerId,
        public readonly array $data = [],
    ) {
    }
}
