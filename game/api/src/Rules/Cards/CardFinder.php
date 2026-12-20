<?php

declare(strict_types=1);

namespace Ludo\Rules\Cards;

use Ludo\Rules\GameState;
use Ludo\Rules\RuleException;
use Ludo\Rules\Traps\TrapPlacement;
use Ludo\Rules\TurnStep;

/**
 * Trouve les cartes jouables et leurs cibles (règle 18). C'est le seul endroit où
 * elles sont calculées : l'aperçu envoyé au joueur (turn.cards) et le contrôle de
 * sa demande viennent tous d'ici, comme PowerFinder pour les pouvoirs.
 */
final class CardFinder
{
    /**
     * Cartes jouables maintenant par le joueur actif : pendant « roll », avant le
     * premier lancer du tour, si aucune carte n'a été jouée.
     *
     * @return list<CardOption> une par sorte de carte, dans l'ordre de la main ;
     *         sans les cartes qui n'ont aucune cible ou case permise
     */
    public static function available(GameState $state): array
    {
        $turn = $state->turn;

        // Rien non plus pendant le choix du Voleur après un Vol à la main pleine (règle 39).
        $isWaiting = $turn?->stealChoice !== null;

        if ($turn === null || $turn->step !== TurnStep::Roll || $turn->hasRolled || $turn->cardPlayed || $isWaiting) {
            return [];
        }

        $options = [];
        $player = $state->activePlayer();

        // array_unique garde la première carte de chaque sorte, dans l'ordre de la main.
        foreach (array_unique(Card::names($player->hand)) as $name) {
            $card = Card::from($name);
            $option = match ($card) {
                Card::LoadedDice => new CardOption($card, LoadedDice::faces()),
                Card::DoubleSprint => DoubleSprint::refusal($turn) === null ? new CardOption($card) : null,
                Card::CursedRoll => new CardOption($card, [], CursedRoll::targets($state)),
                Card::ForcePush => new CardOption($card, [], ForcePush::targets($state)),
                Card::PitTrap, Card::SpikeTrap => new CardOption(
                    $card,
                    squares: TrapPlacement::squares($state, $player),
                ),
            };

            // Une carte sans aucune cible ou case permise n'est pas proposée.
            $hasChoice = match (true) {
                $option === null => false,
                $card->isTrap() => $option->squares !== [],
                in_array($card, [Card::CursedRoll, Card::ForcePush], true) => $option->targets !== [],
                default => true,
            };

            if ($hasChoice) {
                $options[] = $option;
            }
        }

        return $options;
    }

    /**
     * Contrôle la carte demandée par le joueur actif. L'étape du tour a déjà été
     * contrôlée par le moteur.
     *
     * @return CardTarget|null la cible (Lancer maudit, Poussée de force), sinon null
     *         (Dé pipé, Sprint double, pièges)
     * @throws RuleException ILLEGAL_CARD, avec la raison du refus
     */
    public static function one(GameState $state, CardPlay $play): ?CardTarget
    {
        $player = $state->activePlayer();

        $result = match (true) {
            !in_array($play->card, $player->hand, true) => "Vous n'avez pas cette carte en main.",
            $state->turn->cardPlayed => 'Vous avez déjà joué une carte pendant ce tour.',
            default => match ($play->card) {
                Card::LoadedDice => LoadedDice::refusal($play->face),
                Card::DoubleSprint => DoubleSprint::refusal($state->turn),
                Card::CursedRoll => CursedRoll::attempt($state, $play->targetPlayerId),
                Card::ForcePush => ForcePush::attempt(
                    $state,
                    $play->targetPlayerId === null ? null : $state->presentPlayer($play->targetPlayerId),
                    $play->targetPawn,
                ),
                Card::PitTrap, Card::SpikeTrap => TrapPlacement::refusal($state, $player, $play->square),
            },
        };

        if (is_string($result)) {
            throw new RuleException(RuleException::ILLEGAL_CARD, $result);
        }

        return $result;
    }
}
