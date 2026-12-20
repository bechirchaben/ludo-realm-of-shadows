<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Powers\StealChoice;

/**
 * Les contrôles faits avant chaque action d'un joueur : la partie est en cours,
 * c'est son tour, et le tour est à la bonne étape. Chacun lève une RuleException
 * avec le code du contrat ; le moteur (GameEngine) et l'API (PlayService) les appellent.
 */
final class TurnGuard
{
    public static function requirePlaying(GameState $state): void
    {
        if ($state->status !== GameStatus::Playing) {
            throw new RuleException(RuleException::GAME_NOT_PLAYING, "La partie n'est pas en cours.");
        }
    }

    public static function requireTurnOf(GameState $state, int $playerId): void
    {
        self::requirePlaying($state);

        if ($state->activePlayer()->id !== $playerId) {
            throw new RuleException(RuleException::NOT_YOUR_TURN, "Ce n'est pas votre tour.");
        }
    }

    /**
     * Lancer pendant « roll », déplacer pendant « move ». Un lancer attend aussi le
     * choix du Voleur après un Vol à la main pleine (règle 39).
     */
    public static function requireStep(GameState $state, TurnStep $expected): void
    {
        if ($state->turn->step !== $expected) {
            $message = $expected === TurnStep::Roll
                ? "Choisissez d'abord un personnage à déplacer."
                : "Lancez d'abord le dé.";

            throw new RuleException(RuleException::WRONG_STEP, $message);
        }

        if ($expected === TurnStep::Roll) {
            StealChoice::requireNone($state);
        }
    }

    /**
     * Pouvoirs et cartes : pendant « roll », avant le premier lancer du tour, et pas
     * pendant le choix du Voleur (règle 39).
     */
    public static function requireBeforeFirstRoll(GameState $state, int $playerId, string $message): void
    {
        self::requireTurnOf($state, $playerId);

        if ($state->turn->step !== TurnStep::Roll || $state->turn->hasRolled) {
            throw new RuleException(RuleException::WRONG_STEP, $message);
        }

        StealChoice::requireNone($state);
    }
}
