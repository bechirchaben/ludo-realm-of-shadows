<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Un personnage repoussé en arrière : par le Coup de bouclier du Chevalier
 * (3 cases, règle 13) ou par la Poussée de force (2 cases, règle 22). La règle est
 * la même : il recule sur son propre parcours, jamais derrière sa case de départ,
 * en passant par-dessus tout, et il capture sur sa case d'arrivée comme par un
 * déplacement sans 6. Aucune relance, et pas de carte en plus.
 */
final class PushBack
{
    /**
     * @param int $targetTo position du repoussé après le recul (depuis sa case de départ)
     * @param list<array{playerId: int, pawn: int}> $captured personnages capturés
     * @param list<array{playerId: int, pawn: int}> $resisted Chevaliers qui résistent
     */
    private function __construct(
        public readonly int $targetTo,
        public readonly array $captured,
        public readonly array $resisted,
    ) {
    }

    /**
     * Résultat du recul, sans rien changer à l'état.
     */
    public static function of(GameState $state, PlayerState $target, int $pawn, int $squares): self
    {
        $targetTo = max(GameRules::START, $target->pawns[$pawn] - $squares);

        // Les Chevaliers résistent (pas de 6), et rien ne se passe sur une case
        // protégée. Ses propres alliés restent : une pile de 3 est alors possible.
        [$captured, $resisted] = Capture::at($state, $target, $targetTo, false);

        return new self($targetTo, $captured, $resisted);
    }
}
