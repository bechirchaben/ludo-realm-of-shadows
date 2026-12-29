<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Une ligne de la table d'essai « items », sous forme d'objet.
final class Item
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $code,
    ) {
    }
}
