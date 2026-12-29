<?php

declare(strict_types=1);

namespace Ludo\Rules\Powers;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\EventType;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\Night\NightEvents;
use Ludo\Rules\PlayerState;
use Ludo\Rules\RuleException;

/**
 * Vol à la main pleine (règle 39) : la carte volée attend dans le tour
 * (Turn::$stealChoice) que le Voleur choisisse. Il la jette, ou la garde en jetant
 * une de ses cartes. Tant qu'il n'a pas choisi, il ne peut ni lancer, ni jouer une
 * carte ou un pouvoir. Si le temps finit avant, la carte volée est jetée.
 *
 * Dans « stealResolved », seul le Voleur voit la carte jetée (« dropped ») ; le
 * Voleur et le volé voient la carte volée (« stolen ») ; les autres, ni l'une ni l'autre.
 */
final class StealChoice
{
    /**
     * @throws RuleException WRONG_STEP si une carte volée attend le choix du Voleur
     */
    public static function requireNone(GameState $state): void
    {
        if ($state->turn?->stealChoice !== null) {
            throw new RuleException(RuleException::WRONG_STEP, "Choisissez d'abord quoi faire de la carte volée : "
                . 'la jeter, ou la garder en jetant une de vos cartes.');
        }
    }

    /**
     * Le choix du Voleur : $drop null jette la carte volée ; sinon la carte d'indice
     * $drop de sa main part à la défausse et la carte volée va à la fin de sa main.
     *
     * @param GameState $state copie de l'état, modifiée ici
     * @throws RuleException WRONG_STEP sans carte volée en attente, ILLEGAL_POWER si
     *         l'indice n'est pas celui d'une carte de sa main
     */
    public static function resolve(GameState $state, ?int $drop): GameEvent
    {
        $pending = $state->turn->stealChoice
            ?? throw new RuleException(RuleException::WRONG_STEP, "Aucune carte volée n'attend votre choix.");
        $thief = $state->activePlayer();

        if ($drop !== null && !array_key_exists($drop, $thief->hand)) {
            throw new RuleException(RuleException::ILLEGAL_POWER, sprintf(
                "Cette carte n'est pas dans votre main : choisissez de 0 à %d, ou rien pour jeter la carte volée.",
                count($thief->hand) - 1,
            ));
        }

        $dropped = $drop === null ? $pending->card : $thief->hand[$drop];

        if ($drop !== null) {
            array_splice($thief->hand, $drop, 1);
            $thief->hand[] = $pending->card;
        }

        $state->discard[] = $dropped;
        $state->turn->stealChoice = null;

        return self::event($state, $thief, $pending, $dropped, $drop !== null, false);
    }

    /**
     * Temps écoulé avant le choix : la carte volée part à la défausse. À appeler
     * avant que le tour passe.
     *
     * @param GameState $state copie de l'état, modifiée ici
     * @return GameEvent|null « stealResolved » automatique, ou null si rien n'attendait
     */
    public static function discardPending(GameState $state): ?GameEvent
    {
        $pending = $state->turn?->stealChoice;

        if ($pending === null) {
            return null;
        }

        $state->discard[] = $pending->card;
        $state->turn->stealChoice = null;

        return self::event($state, $state->activePlayer(), $pending, $pending->card, false, true);
    }

    /**
     * « stealResolved », avec la version de chaque lecteur.
     */
    private static function event(
        GameState $state,
        PlayerState $thief,
        StolenCard $pending,
        Card $dropped,
        bool $kept,
        bool $automatic,
    ): GameEvent {
        $truth = [
            'kept' => $kept,
            'dropped' => $dropped->value,
            'stolen' => $pending->card->value,
            'automatic' => $automatic,
        ];

        // Le jour comme la nuit, chaque joueur reçoit sa version (même aide que la nuit).
        return NightEvents::veiled(
            $state,
            new GameEvent(EventType::StealResolved, $thief->id, $truth),
            fn (?int $reader) => array_replace($truth, [
                'dropped' => $reader === $thief->id ? $truth['dropped'] : null,
                'stolen' => in_array($reader, [$thief->id, $pending->victimId], true) ? $truth['stolen'] : null,
            ]),
        );
    }
}
