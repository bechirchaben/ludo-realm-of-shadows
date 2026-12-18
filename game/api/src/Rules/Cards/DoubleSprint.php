<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameRules;
use Ludo\Rules\GameState;
use Ludo\Rules\Turn;

/**
 * Sprint double (doubleSprint, 2 cartes, règle 20) : quand ce tour s'arrête (fin
 * normale, troisième 6 ou temps écoulé), vous rejouez un tour complet : pioche,
 * carte, pouvoir, lancer et 60 secondes neuves. Pas jouable pendant ce tour en
 * plus. Rien si vous avez fini ou quitté la partie entre-temps.
 */
final class DoubleSprint
{
    /**
     * Raison du refus, ou null si la carte peut être jouée pendant ce tour.
     */
    public static function refusal(Turn $turn): ?string
    {
        return $turn->bonus ? 'Le Sprint double ne se joue pas pendant le tour en plus qu\'il donne.' : null;
    }

    /**
     * @return array<string, mixed> champs de l'événement « cardPlayed » (aucun en plus)
     */
    public static function play(GameState $state): array
    {
        $state->turn->sprintPending = true;

        return [];
    }

    /**
     * Le tour s'arrête : si un Sprint double a été joué et que le joueur est encore
     * en jeu, il commence son tour en plus. La pioche suit (voir TurnCycle).
     *
     * @return GameEvent|null « bonusTurn », ou null s'il n'y a pas de tour en plus
     */
    public static function startBonusTurn(GameState $state, int $nowMs): ?GameEvent
    {
        $player = $state->activePlayer();

        if (!$state->turn->sprintPending || !$player->isInPlay()) {
            return null;
        }

        $state->turn = new Turn($player->seat, $nowMs + GameRules::TURN_DURATION_MS, bonus: true);

        return new GameEvent(EventType::BonusTurn, $player->id);
    }
}
