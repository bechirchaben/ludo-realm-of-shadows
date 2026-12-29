<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Carnet partagé (une seule instance par conteneur) : chacun y note son passage.
final class Trace
{
    /** @var list<string> */
    public array $steps = [];
}
