<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

/**
 * Une cible permise pour un pouvoir, avec son résultat déjà calculé. Comme Move,
 * elle sert à la fois à l'aperçu (turn.powers) et au pouvoir réellement joué.
 */
final class PowerTarget
{
    /**
     * @param int $playerId joueur du personnage visé
     * @param int $pawn personnage visé
     * @param int $to position du personnage qui utilise le pouvoir, après l'effet
     * @param int $targetTo position du personnage visé après l'effet, depuis SA case de départ
     * @param list<array{playerId: int, pawn: int}> $captured capturés par le personnage repoussé
     * @param list<array{playerId: int, pawn: int}> $resisted Chevaliers qui lui résistent
     */
    public function __construct(
        public readonly int $playerId,
        public readonly int $pawn,
        public readonly int $to,
        public readonly int $targetTo,
        public readonly array $captured = [],
        public readonly array $resisted = [],
    ) {
    }
}
