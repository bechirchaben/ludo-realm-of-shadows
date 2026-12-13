<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\Outcome;
use Ludo\Rules\PlayerState;

/**
 * Une partie d'essai : on choisit les positions et les faces du dé.
 *
 * Le joueur de la place n porte l'identifiant n × 10 (10, 20, 30, 40), pour
 * repérer toute confusion entre place et identifiant.
 */
final class Table
{
    public GameState $state;
    public int $nowMs = 1_000_000;

    /** @var list<GameEvent> événements de la dernière action */
    public array $events = [];

    private readonly GameEngine $engine;

    /**
     * @param array<int, list<int|null>> $pawns positions par place ; par défaut, tous à l'écurie
     */
    public function __construct(array $pawns = [])
    {
        $this->engine = new GameEngine();
        $players = [];

        foreach ([1, 2, 3, 4] as $seat) {
            $start = $pawns[$seat] ?? [null, null, null, null];
            $players[$seat] = new PlayerState($seat * 10, $seat, "Joueur $seat", $start);
        }

        $this->apply($this->engine->start(new GameState(GameStatus::Waiting, $players), $this->nowMs));
    }

    /** Lance le dé avec cette face, par défaut pour le joueur actif. */
    public function roll(int $face, ?int $seat = null): self
    {
        $playerId = ($seat ?? $this->activeSeat()) * 10;

        return $this->apply($this->engine->roll($this->state, $playerId, $face, $this->nowMs));
    }

    /** Déplace un personnage, par défaut pour le joueur actif. */
    public function move(int $pawn, ?int $seat = null): self
    {
        $playerId = ($seat ?? $this->activeSeat()) * 10;

        return $this->apply($this->engine->move($this->state, $playerId, $pawn, $this->nowMs));
    }

    public function expire(): self
    {
        return $this->apply($this->engine->expireTurn($this->state, $this->nowMs));
    }

    public function isExpired(): bool
    {
        return $this->engine->isTurnExpired($this->state, $this->nowMs);
    }

    public function activeSeat(): ?int
    {
        return $this->state->turn?->seat;
    }

    public function step(): ?string
    {
        return $this->state->turn?->step->value;
    }

    /**
     * @return list<int|null>
     */
    public function pawns(int $seat): array
    {
        return $this->state->players[$seat]->pawns;
    }

    /**
     * @return list<string>
     */
    public function eventTypes(): array
    {
        return array_map(fn (GameEvent $event) => $event->type->value, $this->events);
    }

    private function apply(Outcome $outcome): self
    {
        $this->state = $outcome->state;
        $this->events = $outcome->events;

        return $this;
    }
}
