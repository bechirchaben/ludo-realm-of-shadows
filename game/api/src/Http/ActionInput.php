<?php

declare(strict_types=1);

namespace Ludo\Http;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\GameRules;
use Ludo\Rules\Night\Side;
use Ludo\Rules\Powers\Power;

/**
 * Action demandée par un joueur, une fois vérifiée.
 */
final class ActionInput
{
    public const string ROLL = 'roll';
    public const string MOVE = 'move';
    public const string POWER = 'power';
    public const string CARD = 'card';
    public const string STEAL_CHOICE = 'stealChoice';

    /** Champs attendus pour chaque type d'action, ni plus ni moins. */
    private const array FIELDS = [
        self::ROLL => ['type', 'version'],
        self::MOVE => ['type', 'version', 'pawn'],
        self::POWER => ['type', 'version', 'power', 'pawn', 'target'],
        self::CARD => ['type', 'version', 'card'],
        self::STEAL_CHOICE => ['type', 'version', 'drop'],
    ];

    /** La nuit, le Coup de bouclier frappe un côté au lieu de viser une cible (règle 35). */
    private const array BLIND_BASH_FIELDS = ['type', 'version', 'power', 'pawn', 'side'];

    /** Champs en plus pour chaque carte, ni plus ni moins. */
    private const array CARD_FIELDS = [
        'loadedDice' => ['face'],
        'doubleSprint' => [],
        'cursedRoll' => ['target'],
        'forcePush' => ['target'],
        'pitTrap' => ['square'],
        'spikeTrap' => ['square'],
    ];

    /** Champs attendus dans « target », ni plus ni moins : un personnage, ou un joueur (Lancer maudit). */
    private const array PAWN_TARGET = ['pawn', 'playerId'];
    private const array PLAYER_TARGET = ['playerId'];

    /**
     * @param Power|null $power seulement pour l'action « power »
     * @param array{playerId: int, pawn?: int}|null $target personnage visé, ou joueur visé
     * @param Card|null $card seulement pour l'action « card », comme $face et $square
     * @param Side|null $side seulement pour le Coup de bouclier de la nuit
     * @param int|null $drop seulement pour « stealChoice » : indice de la carte à jeter,
     *        null pour jeter la carte volée (règle 39)
     */
    private function __construct(
        public readonly string $type,
        public readonly int $version,
        public readonly ?int $pawn,
        public readonly ?Power $power = null,
        public readonly ?array $target = null,
        public readonly ?Card $card = null,
        public readonly ?int $face = null,
        public readonly ?int $square = null,
        public readonly ?Side $side = null,
        public readonly ?int $drop = null,
    ) {
    }

    /**
     * @param array<mixed>|null $body corps JSON, null s'il est illisible
     * @param bool $isNight la nuit, le Coup de bouclier demande « side » au lieu de « target »
     */
    public static function fromBody(?array $body, bool $isNight = false): self
    {
        $body ??= [];
        $type = $body['type'] ?? null;

        if (!is_string($type) || !isset(self::FIELDS[$type])) {
            throw ApiError::invalidAction(['type']);
        }

        $card = is_string($body['card'] ?? null) ? Card::tryFrom($body['card']) : null;
        $power = is_string($body['power'] ?? null) ? Power::tryFrom($body['power']) : null;
        $isBlindBash = $type === self::POWER && $power === Power::ShieldBash && $isNight;
        $expected = $isBlindBash ? self::BLIND_BASH_FIELDS : self::FIELDS[$type];
        $allowed = $expected;

        if ($type === self::CARD && $card !== null) {
            $expected = [...$expected, ...self::CARD_FIELDS[$card->value]];
            $allowed = $expected;
        } elseif ($type === self::CARD) {
            // Carte inconnue : on ne sait pas quels champs elle demande. Seuls « card »
            // et les champs qu'aucune carte ne demande sont en cause.
            $allowed = [...$expected, ...array_merge(...array_values(self::CARD_FIELDS))];
        }

        // Un champ en trop (une valeur de dé, par exemple) est refusé.
        $invalid = array_map('strval', array_keys(array_diff_key($body, array_flip($allowed))));

        // is_int et non is_numeric : "41" et 41.5 doivent être refusés.
        $version = $body['version'] ?? null;
        if (!is_int($version) || $version < 0) {
            $invalid[] = 'version';
        }

        $pawn = $body['pawn'] ?? null;
        if (in_array('pawn', $expected, true) && !self::isPawnNumber($pawn)) {
            $invalid[] = 'pawn';
        }

        if (in_array('power', $expected, true) && $power === null) {
            $invalid[] = 'power';
        }

        $target = $body['target'] ?? null;
        $isCurse = $type === self::CARD && $card === Card::CursedRoll;
        $targetFields = $isCurse ? self::PLAYER_TARGET : self::PAWN_TARGET;
        if (in_array('target', $expected, true) && !self::isTarget($target, $targetFields)) {
            $invalid[] = 'target';
        }

        if ($type === self::CARD && $card === null) {
            $invalid[] = 'card';
        }

        // Un entier : une face hors de 1 à 6 est refusée par la règle (ILLEGAL_CARD).
        $face = $body['face'] ?? null;
        if (in_array('face', $expected, true) && !is_int($face)) {
            $invalid[] = 'face';
        }

        // Un entier : une case hors de 0 à 55 est refusée par la règle (ILLEGAL_CARD).
        $square = $body['square'] ?? null;
        if (in_array('square', $expected, true) && !is_int($square)) {
            $invalid[] = 'square';
        }

        $side = is_string($body['side'] ?? null) ? Side::tryFrom($body['side']) : null;
        if (in_array('side', $expected, true) && $side === null) {
            $invalid[] = 'side';
        }

        // Obligatoire, mais null est permis : un entier, ou null pour jeter la carte
        // volée. Un indice hors de la main est refusé par la règle (ILLEGAL_POWER).
        $drop = $body['drop'] ?? null;
        $hasDrop = array_key_exists('drop', $body) && ($drop === null || is_int($drop));
        if (in_array('drop', $expected, true) && !$hasDrop) {
            $invalid[] = 'drop';
        }

        if ($invalid !== []) {
            throw ApiError::invalidAction($invalid);
        }

        $hasTarget = in_array('target', $expected, true);

        $target = $hasTarget ? $target : null;

        return new self($type, $version, $pawn, $power, $target, $card, $face, $square, $side, $drop);
    }

    /**
     * Un numéro de personnage : entier de 0 à 3.
     */
    private static function isPawnNumber(mixed $value): bool
    {
        return is_int($value) && $value >= 0 && $value < count(GameRules::CHARACTERS);
    }

    /**
     * Un objet avec exactement ces champs, dans n'importe quel ordre : « playerId »
     * (entier) et, s'il est demandé, « pawn » (numéro de personnage).
     *
     * @param list<string> $fields champs attendus, rangés par ordre alphabétique
     */
    private static function isTarget(mixed $target, array $fields): bool
    {
        if (!is_array($target)) {
            return false;
        }

        $keys = array_map('strval', array_keys($target));
        sort($keys);

        return $keys === $fields
            && is_int($target['playerId'])
            && (!in_array('pawn', $fields, true) || self::isPawnNumber($target['pawn']));
    }
}
