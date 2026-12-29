<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Valeurs par défaut : gardées, sauf si le type a été enregistré avec set().
final class WithDefaults
{
    public function __construct(
        public readonly Clock $clock,
        public readonly string $label = 'défaut',
        public readonly ?Storage $storage = null,
    ) {
    }
}
