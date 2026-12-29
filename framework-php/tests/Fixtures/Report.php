<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Deux niveaux : Report → Greeter → Clock, et Clock demandé deux fois (partagé).
final class Report
{
    public function __construct(public readonly Greeter $greeter, public readonly Clock $clock)
    {
    }
}
