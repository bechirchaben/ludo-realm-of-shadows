<?php

declare(strict_types=1);

namespace App\Lib\Cli\Commands;

use App\Lib\Cli\Command;
use App\Lib\Cli\Output;
use App\Lib\Database\Database;
use App\Lib\Database\Migrator;

/**
 * migrate <dossier> : applique les migrations pas encore jouées.
 */
final class MigrateCommand implements Command
{
    /**
     * @param \Closure(): Database $connect ouvre la connexion, seulement quand la commande est lancée
     */
    public function __construct(private readonly \Closure $connect)
    {
    }

    public function name(): string
    {
        return 'migrate';
    }

    public function usage(): string
    {
        return '<dossier>';
    }

    public function description(): string
    {
        return 'Applique les migrations SQL pas encore jouées (connexion : variables DB_*).';
    }

    public function run(array $arguments, Output $output): int
    {
        if (count($arguments) !== 1) {
            throw new \InvalidArgumentException('un seul argument attendu : le dossier des migrations.');
        }

        $db = ($this->connect)();
        // Le verrou pg_advisory_lock n'existe que sur PostgreSQL.
        $lockId = $db->driver() === 'pgsql' ? Migrator::DEFAULT_LOCK_ID : null;
        $applied = (new Migrator($db, $arguments[0], $lockId))->run();

        foreach ($applied as $file) {
            $output->line("Migration appliquée : $file");
        }

        $output->line($applied === [] ? 'La base est déjà à jour.' : 'La base est à jour.');

        return 0;
    }
}
