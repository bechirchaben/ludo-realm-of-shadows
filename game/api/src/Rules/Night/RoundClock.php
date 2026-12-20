<?php

declare(strict_types=1);

namespace Ludo\Rules\Night;

use Ludo\Rules\GameRules;

/**
 * Le compte des tours complets (règle 30) : 5 de jour, puis 2 de nuit, en boucle.
 *
 * Un tour complet est fini quand chaque joueur encore en jeu a eu son tour une
 * fois. On retient la place qui l'a ouvert : quand la main repasse par cette place
 * (même si son joueur est parti ou classé entre-temps), un nouveau tour complet
 * commence (voir TurnCycle). La phase se déduit du numéro du tour complet.
 */
final class RoundClock
{
    /**
     * @param int $round numéro du tour complet en cours, 1 au lancement
     * @param int $firstSeat place qui a ouvert ce tour complet
     */
    public function __construct(
        public readonly int $round,
        public readonly int $firstSeat,
    ) {
    }

    /**
     * Premier tour complet de la partie, de jour, ouvert par cette place.
     */
    public static function start(int $seat): self
    {
        return new self(1, $seat);
    }

    /**
     * Tour complet suivant, ouvert par cette place.
     */
    public function next(int $seat): self
    {
        return new self($this->round + 1, $seat);
    }

    public function phase(): Phase
    {
        return $this->position() < GameRules::DAY_ROUNDS ? Phase::Day : Phase::Night;
    }

    public function isNight(): bool
    {
        return $this->phase() === Phase::Night;
    }

    /**
     * Tours complets restants dans cette phase, celui en cours compris : 5 à 1 le
     * jour, 2 à 1 la nuit.
     */
    public function roundsLeft(): int
    {
        $phaseEnd = $this->isNight() ? GameRules::DAY_ROUNDS + GameRules::NIGHT_ROUNDS : GameRules::DAY_ROUNDS;

        return $phaseEnd - $this->position();
    }

    /**
     * Rang du tour complet dans le cycle jour + nuit : 0 à 4 le jour, 5 et 6 la nuit.
     */
    private function position(): int
    {
        return ($this->round - 1) % (GameRules::DAY_ROUNDS + GameRules::NIGHT_ROUNDS);
    }
}
