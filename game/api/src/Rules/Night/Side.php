<?php

declare(strict_types=1);

namespace Ludo\Rules\Night;

/**
 * Côté frappé par un Coup de bouclier à l'aveugle (règle 35), avec son nom dans l'API.
 */
enum Side: string
{
    /** La case juste devant le Chevalier (progress + 1). */
    case Ahead = 'ahead';
    /** La case juste derrière lui sur le circuit commun. */
    case Behind = 'behind';
}
