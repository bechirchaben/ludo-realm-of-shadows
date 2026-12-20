<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\GameRules;
use Ludo\Rules\PlayerState;

/**
 * Recharge des pouvoirs (règle 38). Après usage, le compteur du personnage prend
 * sa valeur (GameRules::POWER_COOLDOWNS) ; il baisse de 1 au début de chaque tour
 * de ce joueur, tour sauté compris (voir TurnCycle). À 0, le pouvoir revient.
 */
final class Cooldown
{
    /**
     * Le pouvoir de ce personnage vient de servir.
     */
    public static function start(PlayerState $player, int $pawn): void
    {
        $player->cooldowns[$pawn] = GameRules::POWER_COOLDOWNS[$pawn];
    }

    /**
     * Un tour de ce joueur commence : chaque compteur baisse de 1, sans passer sous 0.
     */
    public static function tick(PlayerState $player): void
    {
        $player->cooldowns = array_map(fn (int $turns) => max(0, $turns - 1), $player->cooldowns);
    }

    /**
     * Raison du refus si le personnage de ce pouvoir est en recharge, sinon null.
     */
    public static function refusal(PlayerState $player, Power $power): ?string
    {
        $turns = $player->cooldowns[$power->character()];

        if ($turns === 0) {
            return null;
        }

        return sprintf(
            'Pouvoir en recharge : %s pourra le réutiliser dans %d %s.',
            $power->characterLabel(),
            $turns,
            $turns === 1 ? 'tour' : 'tours',
        );
    }
}
