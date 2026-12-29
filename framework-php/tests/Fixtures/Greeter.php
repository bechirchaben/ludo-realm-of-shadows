<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Une dépendance : le conteneur doit fabriquer Clock d'abord.
final class Greeter
{
    public function __construct(public readonly Clock $clock)
    {
    }
}
