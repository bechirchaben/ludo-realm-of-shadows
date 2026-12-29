<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

final class NeedsStorage
{
    public function __construct(public readonly Storage $storage)
    {
    }
}
