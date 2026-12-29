<?php

declare(strict_types=1);

namespace App\Lib\Database;

/**
 * Applique, dans l'ordre de leur nom, les fichiers SQL d'un dossier qui n'ont
 * pas encore été joués. Chaque fichier s'appelle AAAAMMJJ_HHMM_description.sql :
 * l'ordre alphabétique est donc l'ordre des dates.
 *
 * Ce qui a été joué est noté dans la table schema_migrations (filename,
 * applied_at). Un fichier et sa ligne de suivi sont dans la même transaction :
 * une migration qui échoue ne laisse aucune trace.
 *
 * Attention : une migration qui contient elle-même COMMIT (ou BEGIN) sort de cette
 * transaction ; elle ne doit donc pas en contenir.
 *
 * Sur PostgreSQL, un verrou (pg_advisory_lock) empêche deux lancements en même
 * temps ; $lockId = null le désactive (pour une base qui n'a pas ce verrou).
 */
final class Migrator
{
    /** Numéro du verrou partagé par tous les programmes de migration (choisi au hasard). */
    public const int DEFAULT_LOCK_ID = 20_261_213;
    // D : « $ » est vraiment la fin du nom (sans D, un « \n » final serait accepté).
    public const string FILE_PATTERN = '/^\d{8}_\d{4}_[a-z0-9_]+\.sql$/D';

    public function __construct(
        private readonly Database $db,
        private readonly string $directory,
        private readonly ?int $lockId = self::DEFAULT_LOCK_ID,
    ) {
    }

    /**
     * @return list<string> noms des migrations appliquées cette fois-ci
     * @throws \RuntimeException dossier absent, nom de fichier incorrect, fichier vide ou migration en échec
     */
    public function run(): array
    {
        if (!is_dir($this->directory)) {
            throw new \RuntimeException("Dossier de migrations introuvable : {$this->directory}");
        }

        if ($this->lockId === null) {
            return $this->applyPending();
        }

        // Deux lancements en même temps : le second attend ici la fin du premier.
        $this->db->run('SELECT pg_advisory_lock(?)', [$this->lockId]);

        try {
            return $this->applyPending();
        } finally {
            $this->db->run('SELECT pg_advisory_unlock(?)', [$this->lockId]);
        }
    }

    /**
     * @return list<string>
     */
    private function applyPending(): array
    {
        // CURRENT_TIMESTAMP (et non now()) : compris par PostgreSQL comme par SQLite.
        $this->db->run(
            'CREATE TABLE IF NOT EXISTS schema_migrations (
                filename   VARCHAR(255) PRIMARY KEY,
                applied_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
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
                throw new \RuntimeException(
                    "Nom de migration incorrect : $file (attendu : AAAAMMJJ_HHMM_description.sql)"
                );
            }
        }

        return $files;
    }

    private function apply(string $file): void
    {
        $sql = file_get_contents($this->directory . '/' . $file);

        // Un fichier sans instruction (vide, ou seulement des commentaires « -- » ou
        // « /* … */ », comme celui que crée make:migration) est refusé : sinon il
        // serait noté comme joué, et le SQL écrit ensuite ne serait jamais appliqué.
        if ($sql === false || self::withoutComments($sql) === '') {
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

    /**
     * Le SQL sans ses commentaires (blocs barre-étoile et lignes « -- »), sans espaces autour.
     */
    private static function withoutComments(string $sql): string
    {
        $sql = (string) preg_replace('#/\*.*?\*/#s', '', $sql);

        return trim((string) preg_replace('/^\s*--.*$/m', '', $sql));
    }
}
