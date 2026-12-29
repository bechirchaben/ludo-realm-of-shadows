<?php

declare(strict_types=1);

namespace FrameworkTests\Fixtures;

// Le type désigne une classe qui n'existe pas : erreur « Classe inconnue ».
final class NeedsMissing
{
    public function __construct(public readonly Greeter $greeter, public readonly MissingClass $missing)
    {
    }
}
