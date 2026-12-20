<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Le classement : qui finit prend la meilleure place libre, qui quitte la partie
 * prend la dernière. Une place donnée ne change jamais.
 */
final class Ranking
{
    public static function best(GameState $state): int
    {
        return min(self::freeRanks($state));
    }

    public static function last(GameState $state): int
    {
        return max(self::freeRanks($state));
    }

    /**
     * Termine la partie s'il ne reste qu'un joueur non classé : sans adversaire,
     * il reçoit la seule place encore libre.
     *
     * @return GameEvent|null l'événement de fin, ou null si la partie continue
     */
    public static function closeIfDecided(GameState $state): ?GameEvent
    {
        $freeRanks = self::freeRanks($state);

        if (count($freeRanks) > 1) {
            return null;
        }

        $winnerId = 0;

        foreach ($state->players as $player) {
            $player->rank ??= min($freeRanks);

            if ($player->rank === 1) {
                $winnerId = $player->id;
            }
        }

        $state->status = GameStatus::Finished;
        $state->turn = null;
        $state->clock = null;

        return new GameEvent(EventType::GameOver, $winnerId);
    }

    /**
     * @return array<int, int> places pas encore données : autant que de joueurs
     *         non classés
     */
    private static function freeRanks(GameState $state): array
    {
        $taken = array_map(fn (PlayerState $player) => $player->rank, $state->players);

        return array_diff(range(1, count($state->players)), $taken);
    }
}
