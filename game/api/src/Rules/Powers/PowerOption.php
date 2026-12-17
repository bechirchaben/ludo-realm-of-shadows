<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

/**
 * Un pouvoir que le joueur actif peut utiliser maintenant, avec toutes ses cibles
 * permises (un élément de turn.powers).
 */
final class PowerOption
{
    /**
     * @param int $pawn personnage qui utilise le pouvoir
     * @param non-empty-list<PowerTarget> $targets
     */
    public function __construct(
        public readonly Power $power,
        public readonly int $pawn,
        public readonly array $targets,
    ) {
    }
}
