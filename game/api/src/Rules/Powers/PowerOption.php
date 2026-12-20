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
     * @param list<PowerTarget> $targets jamais vide, sauf pour le Coup de bouclier à l'aveugle
     * @param bool $blind la nuit, Coup de bouclier à l'aveugle : aucune cible, on choisit
     *        seulement le côté (règle 35)
     */
    public function __construct(
        public readonly Power $power,
        public readonly int $pawn,
        public readonly array $targets,
        public readonly bool $blind = false,
    ) {
    }
}
