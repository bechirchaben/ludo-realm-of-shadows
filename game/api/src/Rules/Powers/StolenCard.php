<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Cards\Card;

/**
 * Carte volée avec une main pleine, en attente du choix du Voleur (règle 39) : elle
 * n'est encore dans aucune main. On retient aussi le volé, seul autre joueur à
 * connaître la carte.
 */
final class StolenCard
{
    public function __construct(
        public readonly Card $card,
        public readonly int $victimId,
    ) {
    }
}
