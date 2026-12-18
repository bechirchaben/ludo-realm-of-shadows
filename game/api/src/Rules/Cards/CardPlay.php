<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

/**
 * Carte demandée par le joueur actif, avec ce qu'elle demande : une face pour le
 * Dé pipé, un joueur pour le Lancer maudit, un personnage pour la Poussée de force,
 * une case du circuit commun (0 à 55) pour un piège.
 */
final class CardPlay
{
    public function __construct(
        public readonly Card $card,
        public readonly ?int $face = null,
        public readonly ?int $targetPlayerId = null,
        public readonly ?int $targetPawn = null,
        public readonly ?int $square = null,
    ) {
    }
}
