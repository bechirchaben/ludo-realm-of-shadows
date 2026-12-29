<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Http\HttpException;
use App\Lib\Http\Request;

/**
 * Vérifie ce que le client envoie pour un message de contact. Rien n'est
 * accepté en silence : une donnée refusée donne une HttpException
 * (415 mauvais type de contenu, 422 donnée invalide).
 */
final class ContactInput
{
    // Champ => longueur maximale (en caractères).
    private const array FIELDS = ['email' => 254, 'subject' => 200, 'message' => 5000];

    /**
     * L'identifiant lu dans l'adresse (?id=...), vérifié avant tout usage.
     *
     * @throws HttpException 422 s'il manque ou n'a pas la bonne forme
     */
    public static function id(Request $request): string
    {
        $id = $request->getQueryParam('id');

        if (!is_string($id) || !ContactStore::isValidId($id)) {
            throw self::invalid(['id' => 'Identifiant manquant ou invalide.']);
        }

        return $id;
    }

    /**
     * Vrai si l'adresse contient un paramètre « id », même s'il n'est pas un texte
     * (?id[]=x). getQueryParam() renvoie null dans les deux cas (absent ou pas un
     * texte) : la présence est donc lue directement dans $_GET.
     */
    public static function hasId(): bool
    {
        return array_key_exists('id', $_GET);
    }

    /**
     * Les champs envoyés, vérifiés. À la création, les trois champs sont
     * obligatoires ; à la modification, au moins un.
     *
     * @return array<string, string>
     * @throws HttpException 415 ou 422
     */
    public static function fields(Request $request, bool $allRequired): array
    {
        $headers = array_change_key_case($request->getHeaders(), CASE_LOWER);

        if (!str_starts_with($headers['content-type'] ?? '', 'application/json')) {
            throw new HttpException(415, 'UNSUPPORTED_MEDIA_TYPE', 'Le corps doit être en JSON (application/json).');
        }

        $data = $request->getJsonBody();

        // Une liste ([1, 2] ou {"0": "a"}) est refusée plus bas : ses clés ne sont pas des champs autorisés.
        if ($data === null) {
            throw self::invalid(['body' => 'Le corps doit être un objet JSON.']);
        }

        $errors = [];

        foreach (array_diff_key($data, self::FIELDS) as $field => $value) {
            $errors[(string) $field] = 'Champ non autorisé.';
        }

        foreach (self::FIELDS as $field => $maxLength) {
            if (!array_key_exists($field, $data)) {
                if ($allRequired) {
                    $errors[$field] = 'Champ obligatoire.';
                }
                continue;
            }

            $error = self::fieldError($field, $data[$field], $maxLength);

            if ($error !== null) {
                $errors[$field] = $error;
            }
        }

        if ($errors === [] && $data === []) {
            $errors['body'] = 'Au moins un champ est attendu.';
        }

        if ($errors !== []) {
            throw self::invalid($errors);
        }

        /** @var array<string, string> $data tous les champs ont été vérifiés comme textes */
        return $data;
    }

    private static function fieldError(string $field, mixed $value, int $maxLength): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return 'Doit être un texte non vide.';
        }

        if (mb_strlen($value) > $maxLength) {
            return "Ne doit pas dépasser $maxLength caractères.";
        }

        if ($field === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return 'Adresse e-mail invalide.';
        }

        return null;
    }

    /**
     * @param array<string, string> $fields champ => raison du refus
     */
    private static function invalid(array $fields): HttpException
    {
        return new HttpException(422, 'INVALID_REQUEST', 'La demande est invalide.', ['fields' => $fields]);
    }
}
