<?php

declare(strict_types=1);

namespace Ludo\Rules;

enum EventType: string
{
    case Joined = 'joined';
    case Started = 'started';
    case Rolled = 'rolled';
    case Moved = 'moved';
    case PowerUsed = 'powerUsed';
    case CardDrawn = 'cardDrawn';
    case CardPlayed = 'cardPlayed';
    case TrapSet = 'trapSet';
    case TrapTriggered = 'trapTriggered';
    case PhaseChanged = 'phaseChanged';
    case StealResolved = 'stealResolved';
    case TurnSkipped = 'turnSkipped';
    case DeckShuffled = 'deckShuffled';
    case BonusTurn = 'bonusTurn';
    case TimedOut = 'timedOut';
    case Finished = 'finished';
    case Left = 'left';
    case GameOver = 'gameOver';
    case Rematch = 'rematch';

    /**
     * Vrai quand le serveur agit seul, faux quand un joueur l'a demandé. Pour
     * « stealResolved », cela dépend de l'événement : voir GameEvent::isAutomatic().
     */
    public function isAutomatic(): bool
    {
        return in_array($this, [
            self::TimedOut,
            self::Finished,
            self::GameOver,
            // La pioche, le mélange et le tour en plus se font tout seuls.
            self::CardDrawn,
            self::DeckShuffled,
            self::BonusTurn,
            // Un piège se déclenche et un tour est sauté sans que personne le demande.
            self::TrapTriggered,
            self::TurnSkipped,
            // La nuit tombe et le jour se lève tout seuls.
            self::PhaseChanged,
        ], true);
    }
}
