<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Http\HttpException;

/**
 * Range les messages de contact de l'exemple : un fichier JSON par message,
 * dans var/contacts/. Le nom du fichier est un identifiant tiré au hasard
 * (jamais une donnée reçue), donc personne ne peut choisir où on écrit.
 */
final class ContactStore
{
    private const string DIRECTORY = __DIR__ . '/../../var/contacts';
    // 16 octets au hasard, écrits en hexadécimal : 32 caractères de 0-9 et a-f.
    private const int ID_BYTES = 16;
    private const string ID_PATTERN = '/^[0-9a-f]{32}$/';

    public static function newId(): string
    {
        return bin2hex(random_bytes(self::ID_BYTES));
    }

    public static function isValidId(string $id): bool
    {
        return preg_match(self::ID_PATTERN, $id) === 1;
    }

    /**
     * @return array<string, mixed>
     * @throws HttpException 404 si aucun message n'a cet identifiant
     */
    public function read(string $id): array
    {
        $json = is_file($this->path($id)) ? file_get_contents($this->path($id)) : false;
        $contact = $json === false ? null : json_decode($json, true);

        if (!is_array($contact)) {
            throw new HttpException(404, 'NOT_FOUND', 'Contact introuvable.');
        }

        return $contact;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $contacts = [];

        foreach (glob(self::DIRECTORY . '/*.json') ?: [] as $file) {
            $json = file_get_contents($file);
            $contact = $json === false ? null : json_decode($json, true);

            if (is_array($contact)) {
                $contacts[] = $contact;
            }
        }

        // Les noms de fichiers sont tirés au hasard : on remet les messages dans
        // l'ordre où ils ont été créés.
        usort($contacts, static fn (array $a, array $b): int =>
            ($a['dateOfCreation'] ?? 0) <=> ($b['dateOfCreation'] ?? 0));

        return $contacts;
    }

    /**
     * @param array<string, mixed> $contact
     * @throws \RuntimeException si le fichier ne peut pas être écrit
     */
    public function write(string $id, array $contact): void
    {
        // 0750 : le serveur lit et écrit, son groupe lit, les autres n'ont aucun droit.
        if (!is_dir(self::DIRECTORY) && !mkdir(self::DIRECTORY, 0750, true) && !is_dir(self::DIRECTORY)) {
            throw new \RuntimeException('Impossible de créer le dossier des contacts.');
        }

        $json = json_encode($contact, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        if (file_put_contents($this->path($id), $json) === false) {
            throw new \RuntimeException("Impossible d'écrire le contact $id.");
        }
    }

    /**
     * @throws HttpException 404 si aucun message n'a cet identifiant
     * @throws \RuntimeException si le fichier existe mais ne peut pas être supprimé
     */
    public function delete(string $id): void
    {
        if (!is_file($this->path($id))) {
            throw new HttpException(404, 'NOT_FOUND', 'Contact introuvable.');
        }

        if (!unlink($this->path($id))) {
            throw new \RuntimeException("Impossible de supprimer le contact $id.");
        }
    }

    /**
     * Le chemin n'est construit qu'avec un identifiant vérifié : pas de « ../ » possible.
     *
     * @throws \LogicException si l'identifiant n'a pas été vérifié avant
     */
    private function path(string $id): string
    {
        if (!self::isValidId($id)) {
            throw new \LogicException('Identifiant de contact non vérifié.');
        }

        return self::DIRECTORY . '/' . $id . '.json';
    }
}
