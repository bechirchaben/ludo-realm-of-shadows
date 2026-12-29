<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// CycleA a besoin de CycleB, qui a besoin de CycleA : boucle sans fin à refuser.
final class CycleA
{
    public function __construct(public readonly CycleB $b)
    {
    }
}
