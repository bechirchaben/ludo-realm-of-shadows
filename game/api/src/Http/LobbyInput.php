<?php

declare(strict_types=1);

namespace Ludo\Http;

use Ludo\Game\GameCode;

/**
 * Vérifie les données reçues pour créer ou rejoindre une partie.
 */
final class LobbyInput
{
    private const int NAME_MIN_LENGTH = 2;
    private const int NAME_MAX_LENGTH = 20;

    /**
     * Caractères qui permettraient un nom vide à l'écran, ou identique à l'œil à
     * celui d'un autre : contrôle (Cc), invisibles (Cf), sauts de ligne (Zl, Zp),
     * accents combinants (M) et cinq « lettres » ou symboles sans aucun dessin.
     * « é » en un seul caractère reste accepté : le navigateur envoie cette forme.
     */
    private const string FORBIDDEN_CHARACTERS =
        '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}\p{M}\x{115F}\x{1160}\x{3164}\x{FFA0}\x{2800}]/u';

    /**
     * @param array<mixed>|null $body corps JSON, null s'il est illisible
     */
    public static function name(?array $body): string
    {
        return self::validate($body, ['name'])['name'];
    }

    /**
     * @param array<mixed>|null $body
     * @return array{code: string, name: string}
     */
    public static function codeAndName(?array $body): array
    {
        return self::validate($body, ['code', 'name']);
    }

    /**
     * @param array<mixed>|null $body
     * @param list<string> $expected champs attendus, ni plus ni moins
     * @return array<string, string> valeurs nettoyées
     */
    private static function validate(?array $body, array $expected): array
    {
        $body ??= [];
        $clean = [];
        $invalid = array_map('strval', array_keys(array_diff_key($body, array_flip($expected))));

        foreach ($expected as $field) {
            $value = $field === 'code'
                ? GameCode::normalize($body[$field] ?? null)
                : self::cleanName($body[$field] ?? null);

            if ($value === null) {
                $invalid[] = $field;
            } else {
                $clean[$field] = $value;
            }
        }

        if ($invalid !== []) {
            throw ApiError::invalidRequest($invalid);
        }

        return $clean;
    }

    /**
     * Nom sans les espaces autour, ou null s'il est invalide.
     */
    private static function cleanName(mixed $value): ?string
    {
        if (!is_string($value) || preg_match(self::FORBIDDEN_CHARACTERS, $value) === 1) {
            return null;
        }

        // \p{Z} : toutes les sortes d'espaces, pas seulement celle du clavier.
        $name = preg_replace('/^\p{Z}+|\p{Z}+$/u', '', $value);
        $length = mb_strlen((string) $name, 'UTF-8');

        return $length >= self::NAME_MIN_LENGTH && $length <= self::NAME_MAX_LENGTH ? $name : null;
    }
}
