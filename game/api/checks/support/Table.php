<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\Move;
use Ludo\Rules\Outcome;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Powers\Power;
use Ludo\Rules\Powers\PowerTarget;
use Ludo\Rules\RuleException;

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
     * @param list<int> $seats places occupées ; par défaut, les 4
     */
    public function __construct(array $pawns = [], array $seats = [1, 2, 3, 4])
    {
        $this->engine = new GameEngine();
        $players = [];

        foreach ($seats as $seat) {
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

    /**
     * Pouvoir du joueur actif (« shieldBash » ou « swap »), sur le personnage
     * $targetPawn de la place $targetSeat.
     */
    public function power(string $power, int $pawn, int $targetSeat, int $targetPawn): self
    {
        $playerId = $this->activeSeat() * 10;
        $outcome = $this->engine->power($this->state, $playerId, Power::from($power), $pawn, $targetSeat * 10, $targetPawn);

        return $this->apply($outcome);
    }

    /**
     * Message reçu quand le joueur actif demande ce pouvoir, qui doit être refusé
     * (ILLEGAL_POWER). Rien ne doit changer.
     */
    public function powerRefusal(string $power, int $pawn, int $targetSeat, int $targetPawn): string
    {
        $before = serialize($this->state);

        try {
            $this->power($power, $pawn, $targetSeat, $targetPawn);
        } catch (RuleException $exception) {
            if ($exception->ruleCode === RuleException::ILLEGAL_POWER && serialize($this->state) === $before) {
                return $exception->getMessage();
            }

            throw $exception;
        }

        throw new \RuntimeException("Le pouvoir $power devait être refusé.");
    }

    /**
     * Cibles proposées pour ce pouvoir (turn.powers) : [place visée, personnage visé,
     * position de celui qui l'utilise après l'effet, position du visé après l'effet].
     *
     * @return list<array{int, int, int, int}>
     */
    public function targets(string $power): array
    {
        foreach ($this->state->powers() as $option) {
            if ($option->power->value === $power) {
                return array_map(
                    fn (PowerTarget $target) => [intdiv($target->playerId, 10), $target->pawn, $target->to, $target->targetTo],
                    $option->targets,
                );
            }
        }

        return [];
    }

    public function expire(): self
    {
        return $this->apply($this->engine->expireTurn($this->state, $this->nowMs));
    }

    /** Ce joueur quitte la partie, que ce soit son tour ou non. */
    public function leave(int $seat): self
    {
        return $this->apply($this->engine->leave($this->state, $seat * 10, $this->nowMs));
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
     * @return list<int> numéros des personnages que le joueur actif peut déplacer
     */
    public function movable(): array
    {
        return array_map(fn (Move $move) => $move->pawn, $this->state->moves());
    }

    /**
     * Message reçu quand le joueur actif essaie de jouer ce personnage, qui doit
     * être refusé.
     */
    public function refusal(int $pawn): string
    {
        try {
            $this->move($pawn);
        } catch (RuleException $exception) {
            if ($exception->ruleCode === RuleException::ILLEGAL_MOVE) {
                return $exception->getMessage();
            }

            throw $exception;
        }

        throw new \RuntimeException("Le personnage $pawn devait être refusé.");
    }

    /**
     * @return array<int, int|null> classement de chaque place
     */
    public function ranks(): array
    {
        return array_map(fn (PlayerState $player) => $player->rank, $this->state->players);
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
