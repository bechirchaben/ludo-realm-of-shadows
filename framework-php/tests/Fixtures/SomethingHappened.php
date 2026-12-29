<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Événement d'essai : les écouteurs y notent leur passage.
final class SomethingHappened
{
    /** @var list<string> */
    public array $notes = [];
}
