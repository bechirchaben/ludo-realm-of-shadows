<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Ce qui arrive aux adversaires d'une case quand un personnage s'y arrête :
 * capturés (renvoyés à l'écurie), ou sauvés par l'armure du Chevalier. Sert au
 * déplacement et au Coup de bouclier (le personnage repoussé capture aussi).
 */
final class Capture
{
    /**
     * Adversaires de la case d'arrivée : ceux qui sont capturés, et les Chevaliers
     * que leur armure protège. Sur une case protégée, il ne se passe rien.
     *
     * @param PlayerState $arriving joueur du personnage qui arrive
     * @param int $progress case d'arrivée, vue par ce joueur
     * @param bool $piercesArmor vrai seulement pour un déplacement fait avec un 6
     * @return array{list<array{playerId: int, pawn: int}>, list<array{playerId: int, pawn: int}>}
     */
    public static function at(GameState $state, PlayerState $arriving, int $progress, bool $piercesArmor): array
    {
        $captured = [];
        $resisted = [];
        $square = Board::circuitSquare($arriving->seat, $progress);

        if ($square === null || Board::isSafeSquare($square)) {
            return [$captured, $resisted];
        }

        foreach ($state->players as $opponent) {
            if ($opponent->seat === $arriving->seat) {
                continue;
            }

            foreach ($opponent->pawnsOnSquare($square) as $pawn) {
                if ($pawn === GameRules::KNIGHT && !$piercesArmor) {
                    $resisted[] = ['playerId' => $opponent->id, 'pawn' => $pawn];
                } else {
                    $captured[] = ['playerId' => $opponent->id, 'pawn' => $pawn];
                }
            }
        }

        return [$captured, $resisted];
    }
}
