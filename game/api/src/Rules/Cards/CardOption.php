<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

/**
 * Une sorte de carte que le joueur actif peut jouer maintenant (turn.cards).
 */
final class CardOption
{
    /**
     * @param list<int> $faces faces permises (Dé pipé seulement)
     * @param list<CardTarget> $targets cibles permises (Lancer maudit, Poussée de force)
     */
    public function __construct(
        public readonly Card $card,
        public readonly array $faces = [],
        public readonly array $targets = [],
    ) {
    }
}
