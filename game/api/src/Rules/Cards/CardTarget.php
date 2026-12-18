<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\PushBack;

/**
 * Cible permise d'une carte : un joueur (Lancer maudit), ou un personnage et son
 * recul déjà calculé (Poussée de force).
 */
final class CardTarget
{
    public function __construct(
        public readonly int $playerId,
        public readonly ?int $pawn = null,
        public readonly ?PushBack $push = null,
    ) {
    }
}
