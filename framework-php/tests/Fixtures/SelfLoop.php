<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// A besoin d'un objet de sa propre classe : boucle à signaler.
final class SelfLoop
{
    public function __construct(public readonly self $other)
    {
    }
}
