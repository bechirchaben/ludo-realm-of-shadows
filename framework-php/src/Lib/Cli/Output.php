<?php

declare(strict_types=1);

namespace App\Lib\Cli;

/**
 * Où écrivent les commandes : les messages normaux sur la sortie standard, les
 * erreurs sur la sortie d'erreur (STDERR), pour qu'un script puisse les séparer.
 */
final class Output
{
    /** @var resource */
    private $out;
    /** @var resource */
    private $err;

    /**
     * @param resource|null $out par défaut STDOUT
     * @param resource|null $err par défaut STDERR
     */
    public function __construct($out = null, $err = null)
    {
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
    }

    public function line(string $text = ''): void
    {
        fwrite($this->out, $text . PHP_EOL);
    }

    public function error(string $text): void
    {
        fwrite($this->err, $text . PHP_EOL);
    }
}
