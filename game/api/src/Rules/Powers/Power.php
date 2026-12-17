<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\GameRules;

/**
 * Les pouvoirs qui se demandent par l'action « power », avant le premier lancer
 * du tour. Le Saut d'obstacle du Cheval n'en fait pas partie : il se choisit en
 * déplaçant le Cheval (voir MoveFinder). Rangés dans l'ordre des personnages.
 */
enum Power: string
{
    case ShieldBash = 'shieldBash';
    case Swap = 'swap';

    /**
     * Seul personnage qui a ce pouvoir.
     */
    public function character(): int
    {
        return match ($this) {
            self::ShieldBash => GameRules::KNIGHT,
            self::Swap => GameRules::MAGE,
        };
    }

    /**
     * Nom du pouvoir, pour les messages.
     */
    public function label(): string
    {
        return match ($this) {
            self::ShieldBash => 'le Coup de bouclier',
            self::Swap => "l'Échange téléporté",
        };
    }

    /**
     * Nom du personnage qui a ce pouvoir, pour les messages.
     */
    public function characterLabel(): string
    {
        return match ($this) {
            self::ShieldBash => 'le Chevalier',
            self::Swap => 'le Mage',
        };
    }
}
