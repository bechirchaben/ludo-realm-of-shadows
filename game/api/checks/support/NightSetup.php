<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Game\GameRecord;
use Ludo\Game\GameView;
use Ludo\Rules\Night\RoundClock;

/**
 * Prépare le jour et la nuit sur une table d'essai, sans jouer tous les tours
 * complets qui précèdent, et lit ce que voit un joueur.
 */
final class NightSetup
{
    /** Premier tour complet de nuit (règle 30 : après 5 tours complets de jour). */
    public const int FIRST_NIGHT = 6;

    /**
     * Met la table à ce tour complet, ouvert par la place qui a la main.
     */
    public static function at(Table $table, int $round = self::FIRST_NIGHT): Table
    {
        $table->state->clock = new RoundClock($round, $table->activeSeat());

        return $table;
    }

    /**
     * Ce que voit le joueur de cette place (champ « game » du contrat).
     *
     * @return array<string, mixed>
     */
    public static function viewOf(Table $table, int $seat): array
    {
        return (new GameView())->build(new GameRecord(1, 'ESSAI', 1, $table->state, null), $seat * 10, 0);
    }
}
