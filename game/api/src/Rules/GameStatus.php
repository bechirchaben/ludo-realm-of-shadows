<?php

declare(strict_types=1);

namespace Ludo\Rules;

enum GameStatus: string
{
    case Waiting = 'waiting';
    case Playing = 'playing';
    case Finished = 'finished';
}
