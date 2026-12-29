<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Paramètre variadique : le conteneur le laisse vide.
final class WithVariadic
{
    /** @var list<Storage> */
    public readonly array $items;

    public function __construct(public readonly Clock $clock, Storage ...$items)
    {
        $this->items = array_values($items);
    }
}
