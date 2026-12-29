<?php

declare(strict_types=1);

namespace FrameworkTests\Support;

/**
 * Lance les contrôles un par un et compte les réussites et les échecs.
 * Un contrôle est une fonction : il réussit s'il se termine sans exception.
 */
final class Checker
{
    private int $passed = 0;
    private int $failed = 0;

    public function run(string $title, callable $check): void
    {
        try {
            $check();
            $this->passed++;
            echo "  [OK]    $title", PHP_EOL;
        } catch (\Throwable $exception) {
            $this->failed++;
            echo "  [ÉCHEC] $title", PHP_EOL, '          ', $exception->getMessage(), PHP_EOL;
        }
    }

    /**
     * Affiche le bilan ; renvoie le code de sortie (0 si tout est bon).
     */
    public function finish(): int
    {
        echo PHP_EOL, "{$this->passed} réussis, {$this->failed} en échec", PHP_EOL;

        return $this->failed === 0 ? 0 : 1;
    }

    /**
     * Échoue si les deux valeurs ne sont pas identiques (===).
     */
    public static function same(mixed $expected, mixed $actual, string $what): void
    {
        if ($expected !== $actual) {
            throw new \RuntimeException(sprintf(
                '%s : attendu %s, obtenu %s',
                $what,
                var_export($expected, true),
                var_export($actual, true),
            ));
        }
    }

    /**
     * Échoue si $action ne lance pas une exception de la classe $class dont le
     * message contient $messagePart (ou est exactement $messagePart si $exact).
     *
     * @param class-string<\Throwable> $class
     */
    public static function throws(string $class, string $messagePart, callable $action, bool $exact = false): void
    {
        try {
            $action();
        } catch (\Throwable $exception) {
            $message = $exception->getMessage();
            $matches = $exact ? $message === $messagePart : str_contains($message, $messagePart);

            if (!$exception instanceof $class || !$matches) {
                throw new \RuntimeException(sprintf(
                    'attendu %s contenant « %s », obtenu %s « %s »',
                    $class,
                    $messagePart,
                    $exception::class,
                    $message,
                ));
            }

            return;
        }

        throw new \RuntimeException("aucune exception, alors qu'on attendait $class « $messagePart »");
    }
}
