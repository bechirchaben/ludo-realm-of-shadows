<?php

declare(strict_types=1);

namespace App\Lib\Cli\Commands;

use App\Lib\Cli\Command;
use App\Lib\Cli\Output;

/**
 * make:migration <description> <dossier> : crée un fichier de migration daté,
 * AAAAMMJJ_HHMM_description.sql, avec seulement un commentaire. Tant que le SQL
 * n'y est pas écrit, migrate le refuse (fichier vide).
 */
final class MakeMigrationCommand implements Command
{
    // D : « $ » est vraiment la fin (sans D, un « \n » final passerait dans le nom du fichier).
    private const string DESCRIPTION_PATTERN = '/^[a-z0-9_]{1,100}$/D';

    public function name(): string
    {
        return 'make:migration';
    }

    public function usage(): string
    {
        return '<description> <dossier>';
    }

    public function description(): string
    {
        return 'Crée un fichier de migration daté (description : a-z, 0-9 et _).';
    }

    public function run(array $arguments, Output $output): int
    {
        if (count($arguments) !== 2) {
            throw new \InvalidArgumentException('deux arguments attendus : la description et le dossier.');
        }

        [$description, $directory] = $arguments;

        if (preg_match(self::DESCRIPTION_PATTERN, $description) !== 1) {
            throw new \InvalidArgumentException(
                "description refusée : « $description » (a-z, 0-9 et _, 100 caractères au plus)."
            );
        }

        if (!is_dir($directory)) {
            throw new \RuntimeException("Dossier introuvable : $directory");
        }

        $path = rtrim($directory, '/\\') . '/' . date('Ymd_Hi') . "_$description.sql";

        // « x » : création seulement, jamais d'écrasement d'un fichier existant.
        $file = @fopen($path, 'x');

        if ($file === false) {
            throw new \RuntimeException("Impossible de créer $path (le fichier existe déjà ?)");
        }

        fwrite($file, "-- Migration : $description" . PHP_EOL . '-- Écrire le SQL ici.' . PHP_EOL);
        fclose($file);
        $output->line("Migration créée : $path");

        return 0;
    }
}
