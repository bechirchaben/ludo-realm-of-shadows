<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Le hasard des cartes (mélange du paquet, carte volée). Le moteur le reçoit au
 * lieu de le tirer lui-même : le serveur lui donne random_int, les vérifications
 * un hasard rejouable, pour retrouver une partie à l'identique.
 */
interface Randomness
{
    /**
     * Un entier au hasard entre $min et $max (compris), chacun avec la même chance.
     */
    public function between(int $min, int $max): int;
}
