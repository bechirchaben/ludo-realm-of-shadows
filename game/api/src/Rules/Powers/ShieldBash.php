<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Capture;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;

/**
 * Effet du Coup de bouclier (Chevalier) sur un adversaire déjà reconnu comme
 * cible permise (voir PowerFinder) : il recule de 3 cases sur son propre parcours,
 * jamais derrière sa case de départ, en passant par-dessus tout.
 */
final class ShieldBash
{
    public static function effect(
        GameState $state,
        PlayerState $player,
        PlayerState $target,
        int $targetPawn,
    ): PowerTarget {
        $targetTo = max(GameRules::START, $target->pawns[$targetPawn] - GameRules::SHIELD_BASH_PUSH);

        // Le repoussé capture comme s'il arrivait par un déplacement sans 6 : les
        // Chevaliers résistent, et rien ne se passe sur une case protégée. Ses
        // propres alliés restent : une pile de 3 est alors possible.
        [$captured, $resisted] = Capture::at($state, $target, $targetTo, false);

        // Le Chevalier, lui, ne bouge pas.
        $knightProgress = $player->pawns[GameRules::KNIGHT];

        return new PowerTarget($target->id, $targetPawn, $knightProgress, $targetTo, $captured, $resisted);
    }
}
