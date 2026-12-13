<?php

declare(strict_types=1);

namespace Ludo\Dice;

use Ludo\Rules\GameRules;

/**
 * Le vrai dé du jeu : random_int est imprévisible et chaque face a la même chance.
 */
final class RandomDiceRoller
{
    public function roll(): int
    {
        return random_int(GameRules::MIN_FACE, GameRules::MAX_FACE);
    }
}
