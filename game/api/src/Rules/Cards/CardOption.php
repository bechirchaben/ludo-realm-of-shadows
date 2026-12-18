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
     * @param list<int> $squares cases où poser un piège, d'après ce que sait le joueur
     */
    public function __construct(
        public readonly Card $card,
        public readonly array $faces = [],
        public readonly array $targets = [],
        public readonly array $squares = [],
    ) {
    }
}
