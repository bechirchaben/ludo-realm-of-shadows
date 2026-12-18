<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Traps\TrapPlacement;

/**
 * Joue une carte déjà acceptée par CardFinder : elle part de la main à la
 * défausse, son effet s'applique, et l'événement « cardPlayed » (visible de tous)
 * raconte ce qui s'est passé. L'étape du tour et le minuteur ne changent pas.
 * Un piège, lui, quitte la main pour le plateau, sans défausse : l'événement est
 * « trapSet », secret pour les autres joueurs (voir TrapPlacement).
 */
final class CardEffect
{
    /**
     * @param GameState $state copie de l'état, modifiée ici
     * @param CardTarget|null $target cible donnée par CardFinder::one()
     */
    public static function apply(GameState $state, CardPlay $play, ?CardTarget $target): GameEvent
    {
        $player = $state->activePlayer();
        $state->turn->cardPlayed = true;

        if ($play->card->isTrap()) {
            return TrapPlacement::set($state, $player, $play->card, $play->square);
        }

        Deck::discard($state, $player, $play->card);

        $fields = match ($play->card) {
            Card::LoadedDice => LoadedDice::play($state, $play->face),
            Card::DoubleSprint => DoubleSprint::play($state),
            Card::CursedRoll => CursedRoll::play($state, $target),
            Card::ForcePush => ForcePush::play($state, $target),
            default => throw new \LogicException('Carte inconnue : ' . $play->card->value),
        };

        return new GameEvent(EventType::CardPlayed, $player->id, ['card' => $play->card->value] + $fields);
    }
}
