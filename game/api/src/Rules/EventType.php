<?php

declare(strict_types=1);

namespace Ludo\Rules;

enum EventType: string
{
    case Joined = 'joined';
    case Started = 'started';
    case Rolled = 'rolled';
    case Moved = 'moved';
    case TimedOut = 'timedOut';
    case Finished = 'finished';
    case GameOver = 'gameOver';

    /**
     * Vrai quand le serveur agit seul, faux quand un joueur l'a demandé.
     */
    public function isAutomatic(): bool
    {
        return !in_array($this, [self::Joined, self::Started, self::Rolled, self::Moved], true);
    }
}
