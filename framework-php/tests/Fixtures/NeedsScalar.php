<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Un texte obligatoire : impossible à deviner, il faut set().
final class NeedsScalar
{
    public function __construct(public readonly string $dsn)
    {
    }
}
