<?php

declare(strict_types=1);

namespace App\Lib\Cli\Commands;

use App\Lib\Cli\Command;
use App\Lib\Cli\Output;
use App\Lib\Http\Router;

/**
 * routes <fichier.json>... : affiche les routes (méthode, adresse, contrôleur,
 * middlewares), après les avoir vérifiées comme le fait le routeur.
 */
final class RoutesCommand implements Command
{
    public function name(): string
    {
        return 'routes';
    }

    public function usage(): string
    {
        return '<fichier.json>...';
    }

    public function description(): string
    {
        return 'Liste les routes : méthode, adresse, contrôleur et middlewares.';
    }

    public function run(array $arguments, Output $output): int
    {
        if ($arguments === []) {
            throw new \InvalidArgumentException('au moins un fichier de routes attendu.');
        }

        $lines = [['MÉTHODE', 'ADRESSE', 'CONTRÔLEUR', 'MIDDLEWARES']];

        foreach (Router::loadRoutes(...$arguments) as $route) {
            Router::validateRoute($route);
            /** @var array{uri: string, method: string, controller: string, middlewares?: list<string>} $route */
            $middlewares = implode(', ', $route['middlewares'] ?? []);
            $lines[] = [$route['method'], $route['uri'], $route['controller'], $middlewares];
        }

        $widths = [];

        foreach (array_keys($lines[0]) as $column) {
            $widths[$column] = max(array_map(fn (array $line): int => mb_strlen($line[$column]), $lines));
        }

        foreach ($lines as $line) {
            $cells = array_map(fn (string $cell, int $width): string => mb_str_pad($cell, $width), $line, $widths);
            $output->line(rtrim(implode('  ', $cells)));
        }

        $output->line(PHP_EOL . (count($lines) - 1) . ' route(s).');

        return 0;
    }
}
