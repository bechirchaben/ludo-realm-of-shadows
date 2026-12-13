<?php

declare(strict_types=1);

namespace Ludo\Game;

/**
 * Code à 6 caractères qui permet de rejoindre une partie.
 */
final class GameCode
{
    private const int LENGTH = 6;

    /** Sans I, O, 0, 1, faciles à confondre. */
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

    /**
     * Code en majuscules, ou null si ce n'est pas un code possible.
     */
    public static function normalize(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) !== self::LENGTH) {
            return null;
        }

        $code = strtoupper($value);

        // strspn compte les caractères du début qui font partie de l'alphabet.
        return strspn($code, self::ALPHABET) === self::LENGTH ? $code : null;
    }
}
