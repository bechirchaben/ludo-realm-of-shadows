<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\Randomness;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Hasard rejouable pour les vérifications : avec la même graine, les mêmes
 * mélanges et les mêmes vols, donc les mêmes parties.
 */
final class SeededRandomness implements Randomness
{
    private readonly Randomizer $randomizer;

    public function __construct(int $seed = 1)
    {
        $this->randomizer = new Randomizer(new Mt19937($seed));
    }

    public function between(int $min, int $max): int
    {
        return $this->randomizer->getInt($min, $max);
    }
}
