<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Ce que le serveur attend du joueur qui a la main. Les étapes des cartes
 * (« draw », « action ») s'ajouteront ici.
 */
enum TurnStep: string
{
    case Roll = 'roll';
    case Move = 'move';
}
