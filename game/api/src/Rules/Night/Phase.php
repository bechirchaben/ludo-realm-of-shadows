<?php

declare(strict_types=1);

namespace Ludo\Rules\Night;

/**
 * Le jour ou la nuit (règle 30), avec son nom dans l'API.
 */
enum Phase: string
{
    case Day = 'day';
    case Night = 'night';
}
