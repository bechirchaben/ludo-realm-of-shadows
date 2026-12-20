<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\Cards\Card;
use Ludo\Rules\Cards\CardPlay;
use Ludo\Rules\GameEngine;
use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\Move;
use Ludo\Rules\Night\Side;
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
     * @param int $seed graine du hasard des cartes (mélanges, vols)
     */
    public function __construct(array $pawns = [], array $seats = [1, 2, 3, 4], int $seed = 1)
    {
        $this->engine = new GameEngine(new SeededRandomness($seed));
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
     * Pouvoir du joueur actif (« shieldBash », « swap » ou « steal »), sur le personnage
     * $targetPawn de la place $targetSeat ; la nuit, le Coup de bouclier frappe un côté
     * (« ahead » ou « behind »), sans cible.
     */
    public function power(string $power, int $pawn, ?int $targetSeat, ?int $targetPawn, ?string $side = null): self
    {
        $playerId = $this->activeSeat() * 10;
        $targetId = $targetSeat === null ? null : $targetSeat * 10;
        $chosen = $side === null ? null : Side::from($side);
        $outcome = $this->engine->power($this->state, $playerId, Power::from($power), $pawn, $targetId, $targetPawn, $chosen);

        return $this->apply($outcome);
    }

    /**
     * Carte du joueur actif : 'loadedDice' (avec $face), 'doubleSprint',
     * 'cursedRoll' (place visée), 'forcePush' (place et personnage visés), ou un
     * piège 'pitTrap' et 'spikeTrap' (case $square du circuit commun).
     */
    public function card(
        string $card,
        ?int $face = null,
        ?int $targetSeat = null,
        ?int $targetPawn = null,
        ?int $square = null,
    ): self {
        $targetId = $targetSeat === null ? null : $targetSeat * 10;
        $play = new CardPlay(Card::from($card), $face, $targetId, $targetPawn, $square);

        return $this->apply($this->engine->card($this->state, $this->activeSeat() * 10, $play));
    }

    /**
     * Message reçu quand le joueur actif demande cette carte, qui doit être refusée
     * avec ce code. Rien ne doit changer.
     */
    public function cardRefusal(
        string $card,
        ?int $face = null,
        ?int $targetSeat = null,
        ?int $targetPawn = null,
        string $code = RuleException::ILLEGAL_CARD,
        ?int $square = null,
    ): string {
        return $this->refused($code, fn () => $this->card($card, $face, $targetSeat, $targetPawn, $square));
    }

    /**
     * Message reçu quand cette action est refusée avec ce code. Rien ne doit changer.
     *
     * @param \Closure(): mixed $action une action sur cette table
     */
    public function refused(string $code, \Closure $action): string
    {
        $before = serialize($this->state);

        try {
            $action();
        } catch (RuleException $exception) {
            if ($exception->ruleCode === $code && serialize($this->state) === $before) {
                return $exception->getMessage();
            }

            throw $exception;
        }

        throw new \RuntimeException("Cette action devait être refusée ($code).");
    }

    /**
     * Choix du Voleur actif après un Vol à la main pleine : null jette la carte volée,
     * sinon l'indice de la carte de sa main à jeter (règle 39).
     */
    public function stealChoice(?int $drop): self
    {
        return $this->apply($this->engine->stealChoice($this->state, $this->activeSeat() * 10, $drop));
    }

    /**
     * Remplace les mains, le paquet et la défausse (noms de cartes).
     *
     * @param array<int, list<string>> $hands main de chaque place citée
     * @param list<string>|null $deck paquet, la carte du dessus en premier (null : inchangé)
     * @param list<string>|null $discard défausse (null : inchangée)
     */
    public function setCards(array $hands, ?array $deck = null, ?array $discard = null): self
    {
        foreach ($hands as $seat => $names) {
            $this->state->players[$seat]->hand = Card::fromNames($names);
        }

        $this->state->deck = $deck === null ? $this->state->deck : Card::fromNames($deck);
        $this->state->discard = $discard === null ? $this->state->discard : Card::fromNames($discard);

        return $this;
    }

    /**
     * @return list<string> main de cette place (noms de cartes)
     */
    public function hand(int $seat): array
    {
        return Card::names($this->state->players[$seat]->hand);
    }

    /**
     * Nombre total de cartes : paquet, défausse, mains, pièges posés et carte volée
     * en attente du choix du Voleur. Toujours 15.
     */
    public function cardTotal(): int
    {
        $total = count($this->state->deck ?? []) + count($this->state->discard) + count($this->state->traps);
        $total += (int) ($this->state->turn?->stealChoice !== null);

        foreach ($this->state->players as $player) {
            $total += count($player->hand);
        }

        return $total;
    }

    /**
     * Message reçu quand le joueur actif demande ce pouvoir, qui doit être refusé
     * (ILLEGAL_POWER). Rien ne doit changer.
     */
    public function powerRefusal(string $power, int $pawn, ?int $targetSeat, ?int $targetPawn, ?string $side = null): string
    {
        $request = fn () => $this->power($power, $pawn, $targetSeat, $targetPawn, $side);

        return $this->refused(RuleException::ILLEGAL_POWER, $request);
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
        return $this->refused(RuleException::ILLEGAL_MOVE, fn () => $this->move($pawn));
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
