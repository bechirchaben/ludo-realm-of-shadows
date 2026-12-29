<?php

declare(strict_types=1);

namespace FrameworkTests\Support;

/**
 * Lance un programme comme dans un terminal et rend son code de sortie, sa
 * sortie standard et sa sortie d'erreur (séparées).
 *
 * Les deux sorties sont écrites dans des fichiers temporaires, lus à la fin :
 * avec des tuyaux, un programme qui écrit beaucoup sur l'une pendant qu'on lit
 * l'autre pourrait rester bloqué.
 */
final class Process
{
    /**
     * @param list<string> $command le programme et ses arguments (jamais passés par un shell)
     * @param array<string, string> $env variables d'environnement ajoutées
     * @return array{code: int, out: string, err: string}
     */
    public static function run(array $command, array $env = []): array
    {
        $outFile = (string) tempnam(sys_get_temp_dir(), 'out');
        $errFile = (string) tempnam(sys_get_temp_dir(), 'err');
        $pipes = [];

        try {
            $process = proc_open(
                $command,
                [1 => ['file', $outFile, 'w'], 2 => ['file', $errFile, 'w']],
                $pipes,
                null,
                [...getenv(), ...$env],
            );

            if ($process === false) {
                throw new \RuntimeException('Impossible de lancer ' . implode(' ', $command));
            }

            $code = proc_close($process);
            $out = (string) file_get_contents($outFile);
            $err = (string) file_get_contents($errFile);

            return ['code' => $code, 'out' => $out, 'err' => $err];
        } finally {
            unlink($outFile);
            unlink($errFile);
        }
    }

    /**
     * Lance la console du framework.
     *
     * @param list<string> $arguments
     * @param array<string, string> $env
     * @return array{code: int, out: string, err: string}
     */
    public static function console(array $arguments, array $env = []): array
    {
        return self::run([PHP_BINARY, __DIR__ . '/../../bin/console', ...$arguments], $env);
    }
}
