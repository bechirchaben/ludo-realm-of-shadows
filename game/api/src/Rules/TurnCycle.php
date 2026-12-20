<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Cards\Deck;
use Ludo\Rules\Cards\DoubleSprint;
use Ludo\Rules\Night\RoundClock;
use Ludo\Rules\Powers\Cooldown;

/**
 * Le passage d'un tour à l'autre : qui a la main ensuite, le tour sauté après une
 * Fosse piégée (règle 27), le compte des tours complets avec le jour et la nuit
 * (règle 30), la recharge des pouvoirs (règle 38) et la pioche automatique au début
 * de chaque tour (règle 17).
 */
final class TurnCycle
{
    /**
     * Premier tour de la partie : l'hôte a la main, et ouvre le premier tour
     * complet, de jour.
     *
     * @return list<GameEvent> la pioche du début de son tour
     */
    public static function first(GameState $state, int $nowMs, Randomness $random): array
    {
        $seat = $state->host()->seat;
        $state->turn = new Turn($seat, $nowMs + GameRules::TURN_DURATION_MS);
        $state->clock = RoundClock::start($seat);

        return self::drawForTurn($state, $random);
    }

    /**
     * Le tour s'arrête. Après un Sprint double, le même joueur rejoue ; sinon la
     * main passe au suivant (une place vide ou un joueur classé est sauté).
     *
     * Le tour d'un joueur tombé dans une Fosse piégée (tour en plus compris) est
     * sauté : « turnSkipped », sans pioche ni minuteur, et la main passe encore. Le
     * tour qui est vraiment joué a un minuteur neuf et commence par la pioche.
     *
     * Le tour en plus ne compte pas dans le tour complet ; un tour sauté, si.
     *
     * @return list<GameEvent> « bonusTurn » s'il y a lieu, les tours sautés et « phaseChanged »
     *         s'il y a lieu, puis la pioche
     */
    public static function next(GameState $state, int $nowMs, Randomness $random): array
    {
        $bonusTurn = DoubleSprint::startBonusTurn($state, $nowMs);
        $events = $bonusTurn === null ? [] : [$bonusTurn];

        if ($bonusTurn === null) {
            array_push($events, ...self::passToNextSeat($state, $nowMs));
        }

        // Chaque tour sauté remet skipNext à faux : la boucle s'arrête toujours.
        while ($state->activePlayer()->skipNext) {
            $skipped = $state->activePlayer();
            $skipped->skipNext = false;
            $events[] = new GameEvent(EventType::TurnSkipped, $skipped->id);
            array_push($events, ...self::passToNextSeat($state, $nowMs));
        }

        return [...$events, ...self::drawForTurn($state, $random)];
    }

    /**
     * La main passe à la place suivante occupée par un joueur encore en course.
     * Si elle repasse par la place qui a ouvert le tour complet, tout le monde a
     * joué : un nouveau tour complet commence avec ce tour-ci. Les recharges de ce
     * joueur baissent de 1, même si ce tour est ensuite sauté (le tour en plus d'un
     * Sprint double ne passe pas par ici).
     *
     * @return list<GameEvent> « phaseChanged » si la nuit tombe ou si le jour se lève
     */
    private static function passToNextSeat(GameState $state, int $nowMs): array
    {
        $clock = $state->clock ?? throw new \LogicException('Une partie en cours compte ses tours complets.');
        $seat = $state->turn->seat;
        $isNewRound = false;

        do {
            $seat = $seat % GameRules::MAX_PLAYERS + 1;
            $isNewRound = $isNewRound || $seat === $clock->firstSeat;
            $player = $state->players[$seat] ?? null;
        } while ($player === null || $player->rank !== null);

        $state->turn = new Turn($seat, $nowMs + GameRules::TURN_DURATION_MS);
        Cooldown::tick($player);

        if (!$isNewRound) {
            return [];
        }

        $state->clock = $clock->next($seat);
        $phase = $state->clock->phase();
        $data = ['phase' => $phase->value, 'round' => $state->clock->round];

        return $phase === $clock->phase() ? [] : [new GameEvent(EventType::PhaseChanged, $player->id, $data)];
    }

    /**
     * @return list<GameEvent>
     */
    private static function drawForTurn(GameState $state, Randomness $random): array
    {
        return Deck::draw($state, $state->activePlayer(), GameRules::TURN_DRAW, Deck::TURN, $random);
    }
}
