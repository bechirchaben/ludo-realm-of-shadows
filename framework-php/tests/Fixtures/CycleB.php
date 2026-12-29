<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

final class CycleB
{
    public function __construct(public readonly CycleA $a)
    {
    }
}
