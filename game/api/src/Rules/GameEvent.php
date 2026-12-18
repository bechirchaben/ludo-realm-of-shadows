<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Quelque chose qui s'est passé dans la partie (pour l'historique et les animations).
 */
final class GameEvent
{
    /**
     * @param array<string, mixed> $data champs propres à ce type d'événement, envoyés à tous
     * @param array<string, mixed> $secret champs envoyés seulement aux joueurs de $readers
     *        (les autres reçoivent null) : cartes piochées, carte volée
     * @param list<int> $readers joueurs qui ont le droit de voir $secret
     * @param array<string, mixed> $replay gardé pour le rejeu, jamais envoyé (ordre du paquet)
     */
    public function __construct(
        public readonly EventType $type,
        public readonly int $playerId,
        public readonly array $data = [],
        public readonly array $secret = [],
        public readonly array $readers = [],
        public readonly array $replay = [],
    ) {
    }
}
