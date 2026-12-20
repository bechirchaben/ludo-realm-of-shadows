<?php

declare(strict_types=1);

namespace Ludo\Rules;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\Cards\CardFinder;
use Ludo\Rules\Cards\CardOption;
use Ludo\Rules\Night\RoundClock;
use Ludo\Rules\Powers\PowerFinder;
use Ludo\Rules\Powers\PowerOption;
use Ludo\Rules\Traps\Trap;

/**
 * Photo complète d'une partie, sans rien savoir de la base ni du réseau.
 */
final class GameState
{
    /**
     * @param array<int, PlayerState> $players rangés par place (1 à 4) ; des places
     *        peuvent manquer (1 et 3 à deux joueurs)
     * @param list<Card>|null $deck Paquet Jour, la carte du dessus en premier ; null
     *        tant que la partie n'est pas lancée. Son ordre n'est jamais envoyé
     * @param list<Card> $discard défausse, dans l'ordre où les cartes y sont arrivées
     * @param list<Trap> $traps pièges posés sur le plateau, dans l'ordre de pose ; au plus
     *        un par case. Secrets : chacun ne voit que les siens (voir GameView)
     * @param RoundClock|null $clock jour et nuit (règle 30), null si la partie n'est pas en cours
     */
    public function __construct(
        public GameStatus $status,
        public array $players,
        public ?Turn $turn = null,
        public ?int $lastRollSeat = null,
        public ?int $lastRollFace = null,
        public ?array $deck = null,
        public array $discard = [],
        public array $traps = [],
        public ?RoundClock $clock = null,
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
     * Est-ce la nuit (règles 31 à 36) ?
     */
    public function isNight(): bool
    {
        return $this->clock?->isNight() ?? false;
    }

    /**
     * Joueur qui a la main, ou null si la partie n'est pas en cours.
     */
    public function activePlayer(): ?PlayerState
    {
        return $this->turn === null ? null : $this->players[$this->turn->seat];
    }

    /**
     * Joueur avec cet identifiant, ou null s'il n'est pas (ou plus) dans la partie.
     */
    public function presentPlayer(int $playerId): ?PlayerState
    {
        foreach ($this->players as $player) {
            if ($player->id === $playerId && !$player->left) {
                return $player;
            }
        }

        return null;
    }

    /**
     * L'hôte : le joueur présent arrivé le premier. Les identifiants suivent
     * l'ordre d'arrivée ; les places, non (une place rendue est redonnée).
     */
    public function host(): ?PlayerState
    {
        $host = null;

        foreach ($this->players as $player) {
            if (!$player->left && ($host === null || $player->id < $host->id)) {
                $host = $player;
            }
        }

        return $host;
    }

    /**
     * Piège posé sur cette case du circuit commun (0 à 55), ou null. Information
     * secrète : réservée aux règles, jamais envoyée telle quelle.
     */
    public function trapAt(?int $square): ?Trap
    {
        foreach ($this->traps as $trap) {
            if ($trap->square === $square) {
                return $trap;
            }
        }

        return null;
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
     * @return list<Move> déplacements que le joueur actif peut choisir maintenant
     */
    public function moves(): array
    {
        if ($this->turn === null || $this->turn->face === null) {
            return [];
        }

        // Le Cheval peut sauter tant que le pouvoir du tour est libre ; trot et Marche
        // de l'ombre, sauf avec la face d'un Dé pipé.
        $turn = $this->turn;

        return MoveFinder::all($this, $this->activePlayer(), $turn->face, !$turn->powerUsed, !$turn->faceLoaded);
    }

    /**
     * @return list<PowerOption> pouvoirs que le joueur actif peut utiliser maintenant
     */
    public function powers(): array
    {
        return PowerFinder::available($this);
    }

    /**
     * @return list<CardOption> cartes que le joueur actif peut jouer maintenant
     */
    public function cards(): array
    {
        return CardFinder::available($this);
    }
}
