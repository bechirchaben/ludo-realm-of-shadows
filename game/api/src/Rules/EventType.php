<?php

declare(strict_types=1);

namespace Ludo\Rules;

enum EventType: string
{
    case Joined = 'joined';
    case Started = 'started';
    case Rolled = 'rolled';
    case Moved = 'moved';
    case PowerUsed = 'powerUsed';
    case TimedOut = 'timedOut';
    case Finished = 'finished';
    case Left = 'left';
    case GameOver = 'gameOver';
    case Rematch = 'rematch';

    /**
     * Vrai quand le serveur agit seul, faux quand un joueur l'a demandé.
     */
    public function isAutomatic(): bool
    {
        return in_array($this, [self::TimedOut, self::Finished, self::GameOver], true);
    }
}
