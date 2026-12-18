<?php

declare(strict_types=1);

namespace Ludo\Dice;

use Ludo\Rules\Randomness;

/**
 * Le vrai hasard des cartes, comme le dé : random_int est imprévisible.
 */
final class SecureRandomness implements Randomness
{
    public function between(int $min, int $max): int
    {
        return random_int($min, $max);
    }
}
