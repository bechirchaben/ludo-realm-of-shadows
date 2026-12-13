<?php

declare(strict_types=1);

namespace Ludo\Database;

use App\Lib\Database\Database;

/**
 * Applique, dans l'ordre de leur nom, les migrations pas encore jouées.
 */
final class Migrator
{
    /** Numéro du verrou partagé par tous les programmes de migration (choisi au hasard). */
    private const int LOCK_ID = 20_261_213;

    private const string FILE_PATTERN = '/^\d{8}_\d{4}_[a-z0-9_]+\.sql$/';

    public function __construct(
        private readonly Database $db,
        private readonly string $directory,
    ) {
    }

    /**
     * @return list<string> noms des migrations appliquées cette fois-ci
     */
    public function run(): array
    {
        // Deux lancements en même temps : le second attend ici la fin du premier.
        $this->db->run('SELECT pg_advisory_lock(?)', [self::LOCK_ID]);

        try {
            return $this->applyPending();
        } finally {
            $this->db->run('SELECT pg_advisory_unlock(?)', [self::LOCK_ID]);
        }
    }

    /**
     * @return list<string>
     */
    private function applyPending(): array
    {
        $this->db->run(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                filename   VARCHAR(255) PRIMARY KEY,
                applied_at TIMESTAMPTZ NOT NULL DEFAULT now()
            )',
        );

        $done = array_column($this->db->fetchAll('SELECT filename FROM schema_migrations'), 'filename');
        $applied = [];

        foreach ($this->listFiles() as $file) {
            if (in_array($file, $done, true)) {
                continue;
            }

            $this->apply($file);
            $applied[] = $file;
        }

        return $applied;
    }

    /**
     * @return list<string> noms des fichiers, triés (donc par date)
     */
    private function listFiles(): array
    {
        $files = array_map('basename', glob($this->directory . '/*.sql') ?: []);
        sort($files);

        foreach ($files as $file) {
            if (preg_match(self::FILE_PATTERN, $file) !== 1) {
                throw new \RuntimeException("Nom de migration incorrect : $file (attendu : AAAAMMJJ_HHMM_description.sql)");
            }
        }

        return $files;
    }

    /**
     * Le fichier et sa ligne de suivi sont dans la même transaction : une
     * migration qui échoue ne laisse aucune trace.
     */
    private function apply(string $file): void
    {
        $sql = file_get_contents($this->directory . '/' . $file);

        if ($sql === false || trim($sql) === '') {
            throw new \RuntimeException("Migration illisible ou vide : $file");
        }

        try {
            $this->db->transaction(function () use ($sql, $file): void {
                $this->db->runScript($sql);
                $this->db->run('INSERT INTO schema_migrations (filename) VALUES (?)', [$file]);
            });
        } catch (\PDOException $exception) {
            throw new \RuntimeException("Migration $file annulée : " . $exception->getMessage(), 0, $exception);
        }
    }
}
