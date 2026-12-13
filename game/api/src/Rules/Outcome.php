<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Résultat d'une action : le nouvel état et ce qui s'est passé.
 */
final class Outcome
{
    /**
     * @param list<GameEvent> $events
     */
    public function __construct(
        public readonly GameState $state,
        public readonly array $events,
    ) {
    }
}
