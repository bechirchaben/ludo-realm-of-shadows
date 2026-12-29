<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Ce que le serveur attend du joueur qui a la main. Les cartes n'ont pas
 * d'étape à elles : elles se jouent pendant « roll », avant le premier lancer,
 * et la pioche est automatique (pas d'étape « draw »).
 */
enum TurnStep: string
{
    case Roll = 'roll';
    case Move = 'move';
}
