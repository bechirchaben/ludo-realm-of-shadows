<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\PlayerState;
use Ludo\Rules\PushBack;

/**
 * Effet du Coup de bouclier (Chevalier) sur un adversaire déjà reconnu comme
 * cible permise (voir PowerFinder) : il recule de 3 cases (voir PushBack, la même
 * règle que la Poussée de force).
 */
final class ShieldBash
{
    public static function effect(
        GameState $state,
        PlayerState $player,
        PlayerState $target,
        int $targetPawn,
    ): PowerTarget {
        $push = PushBack::of($state, $target, $targetPawn, GameRules::SHIELD_BASH_PUSH);

        // Le Chevalier, lui, ne bouge pas.
        $knightProgress = $player->pawns[GameRules::KNIGHT];

        return new PowerTarget(
            $target->id,
            $targetPawn,
            $knightProgress,
            $push->targetTo,
            $push->captured,
            $push->resisted,
        );
    }
}
