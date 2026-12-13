<?php

declare(strict_types=1);

namespace Ludo\Rules;

/**
 * Photo complète d'une partie, sans rien savoir de la base ni du réseau.
 */
final class GameState
{
    /**
     * @param array<int, PlayerState> $players rangés par place (1 à 4) ; des places
     *        peuvent manquer (1 et 3 à deux joueurs)
     */
    public function __construct(
        public GameStatus $status,
        public array $players,
        public ?Turn $turn = null,
        public ?int $lastRollSeat = null,
        public ?int $lastRollFace = null,
    ) {
    }

    /**
     * Copie complète : le moteur modifie la copie, jamais l'état reçu.
     */
    public function copy(): self
    {
        $copy = clone $this;
        $copy->turn = $this->turn === null ? null : clone $this->turn;
        $copy->players = array_map(fn (PlayerState $player) => clone $player, $this->players);

        return $copy;
    }

    /**
     * Joueur qui a la main, ou null si la partie n'est pas en cours.
     */
    public function activePlayer(): ?PlayerState
    {
        return $this->turn === null ? null : $this->players[$this->turn->seat];
    }

    /**
     * Place à donner au prochain joueur, ou null si la partie est complète.
     */
    public function nextFreeSeat(): ?int
    {
        foreach (GameRules::SEAT_ORDER as $seat) {
            if (!isset($this->players[$seat])) {
                return $seat;
            }
        }

        return null;
    }

    /**
     * @return list<int> personnages que le joueur actif peut choisir maintenant
     */
    public function movablePawns(): array
    {
        if ($this->turn === null || $this->turn->face === null) {
            return [];
        }

        return $this->activePlayer()->movablePawns($this->turn->face);
    }

    public function rankedCount(): int
    {
        return count(array_filter($this->players, fn (PlayerState $player) => $player->rank !== null));
    }
}
