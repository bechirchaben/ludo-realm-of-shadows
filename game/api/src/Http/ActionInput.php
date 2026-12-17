<?php

declare(strict_types=1);

namespace Ludo\Http;

use Ludo\Rules\GameRules;
use Ludo\Rules\Powers\Power;

/**
 * Action demandée par un joueur, une fois vérifiée.
 */
final class ActionInput
{
    public const string ROLL = 'roll';
    public const string MOVE = 'move';
    public const string POWER = 'power';

    /** Champs attendus pour chaque type d'action, ni plus ni moins. */
    private const array FIELDS = [
        self::ROLL => ['type', 'version'],
        self::MOVE => ['type', 'version', 'pawn'],
        self::POWER => ['type', 'version', 'power', 'pawn', 'target'],
    ];

    /** Champs attendus dans « target », ni plus ni moins. */
    private const array TARGET_FIELDS = ['playerId', 'pawn'];

    /**
     * @param Power|null $power seulement pour l'action « power », comme $target
     * @param array{playerId: int, pawn: int}|null $target personnage visé
     */
    private function __construct(
        public readonly string $type,
        public readonly int $version,
        public readonly ?int $pawn,
        public readonly ?Power $power = null,
        public readonly ?array $target = null,
    ) {
    }

    /**
     * @param array<mixed>|null $body corps JSON, null s'il est illisible
     */
    public static function fromBody(?array $body): self
    {
        $body ??= [];
        $type = $body['type'] ?? null;

        if (!is_string($type) || !isset(self::FIELDS[$type])) {
            throw ApiError::invalidAction(['type']);
        }

        $expected = self::FIELDS[$type];
        // Un champ en trop (une valeur de dé, par exemple) est refusé.
        $invalid = array_map('strval', array_keys(array_diff_key($body, array_flip($expected))));

        // is_int et non is_numeric : "41" et 41.5 doivent être refusés.
        $version = $body['version'] ?? null;
        if (!is_int($version) || $version < 0) {
            $invalid[] = 'version';
        }

        $pawn = $body['pawn'] ?? null;
        if (in_array('pawn', $expected, true) && !self::isPawnNumber($pawn)) {
            $invalid[] = 'pawn';
        }

        $power = is_string($body['power'] ?? null) ? Power::tryFrom($body['power']) : null;
        if (in_array('power', $expected, true) && $power === null) {
            $invalid[] = 'power';
        }

        $target = $body['target'] ?? null;
        if (in_array('target', $expected, true) && !self::isTarget($target)) {
            $invalid[] = 'target';
        }

        if ($invalid !== []) {
            throw ApiError::invalidAction($invalid);
        }

        return new self($type, $version, $pawn, $power, $type === self::POWER ? $target : null);
    }

    /**
     * Un numéro de personnage : entier de 0 à 3.
     */
    private static function isPawnNumber(mixed $value): bool
    {
        return is_int($value) && $value >= 0 && $value < count(GameRules::CHARACTERS);
    }

    /**
     * Un objet avec exactement « playerId » (entier) et « pawn » (numéro de
     * personnage), dans n'importe quel ordre.
     */
    private static function isTarget(mixed $target): bool
    {
        if (!is_array($target)) {
            return false;
        }

        $keys = array_map('strval', array_keys($target));
        sort($keys);
        $expected = self::TARGET_FIELDS;
        sort($expected);

        return $keys === $expected
            && is_int($target['playerId'])
            && self::isPawnNumber($target['pawn']);
    }
}
