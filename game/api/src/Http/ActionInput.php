<?php

declare(strict_types=1);

namespace Ludo\Http;

use Ludo\Rules\GameRules;

/**
 * Action demandée par un joueur, une fois vérifiée.
 */
final class ActionInput
{
    public const string ROLL = 'roll';
    public const string MOVE = 'move';

    /** Champs attendus pour chaque type d'action, ni plus ni moins. */
    private const array FIELDS = [
        self::ROLL => ['type', 'version'],
        self::MOVE => ['type', 'version', 'pawn'],
    ];

    private function __construct(
        public readonly string $type,
        public readonly int $version,
        public readonly ?int $pawn,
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
        $lastPawn = count(GameRules::CHARACTERS) - 1;
        if (in_array('pawn', $expected, true) && (!is_int($pawn) || $pawn < 0 || $pawn > $lastPawn)) {
            $invalid[] = 'pawn';
        }

        if ($invalid !== []) {
            throw ApiError::invalidAction($invalid);
        }

        return new self($type, $version, $pawn);
    }
}
