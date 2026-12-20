<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\GameEvent;
use Ludo\Rules\GameState;

/**
 * Le compte des tours complets (règle 30), refait à part pour UNE partie, d'après
 * la définition du contrat et non comme le moteur (qui retient la place qui a ouvert
 * le tour complet) : on note qui a eu son tour, et un nouveau tour complet commence
 * au tour suivant dès que tous les joueurs encore en jeu ont joué. Un tour sauté
 * compte ; le tour en plus d'un Sprint double et une relance, non.
 * 5 tours complets de jour, puis 2 de nuit, en boucle.
 */
final class RoundModel
{
    /** @var array<int, true> places qui ont eu leur tour pendant ce tour complet */
    private array $played = [];
    private int $round = 1;
    /** @var list<int> tours complets commencés pendant l'action en cours */
    private array $started = [];

    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * À appeler après chaque action de la partie : compare le compte du moteur au
     * sien, et vérifie l'événement « phaseChanged ».
     *
     * @param GameState $before état juste avant l'action
     */
    public function afterAction(GameState $before, Table $table): void
    {
        $after = $table->state;

        if ($after->turn === null) {
            $this->check->same(null, $after->clock, 'plus de jour ni de nuit après la partie');

            return;
        }

        $this->started = [];
        $this->followTurns($before, $table);
        $this->check->same(
            [$this->round, self::phase($this->round)],
            [$after->clock->round, $after->clock->phase()->value],
            'tour complet et phase',
        );

        // Un événement par tour complet qui change de phase. Deux tours complets peuvent
        // commencer pendant une même action : à deux joueurs, deux tours sautés suffisent.
        $expected = [];
        foreach ($this->started as $round) {
            if (self::phase($round) !== self::phase($round - 1)) {
                $expected[] = ['phase' => self::phase($round), 'round' => $round];
            }
        }
        $changes = array_values(array_filter($table->events, fn (GameEvent $e) => $e->type->value === 'phaseChanged'));
        $this->check->same($expected, array_map(fn (GameEvent $e) => $e->data, $changes), 'phaseChanged quand la phase change');

        // Avant la pioche du tour qui commence.
        $types = array_map(fn (GameEvent $e) => $e->type->value . ($e->data['reason'] ?? ''), $table->events);
        $draw = array_search('cardDrawnturn', $types, true);
        foreach ($changes as $event) {
            $this->check->true($draw === false || $draw > array_search($event, $table->events, true), 'phaseChanged avant la pioche');
        }
    }

    /**
     * Phase d'un tour complet : dans chaque cycle de 7, les 5 premiers de jour.
     */
    private static function phase(int $round): string
    {
        return ($round - 1) % 7 < 5 ? 'day' : 'night';
    }

    /**
     * Les tours qui finissent et commencent pendant cette action, dans l'ordre.
     */
    private function followTurns(GameState $before, Table $table): void
    {
        $after = $table->state;
        $types = $table->eventTypes();
        $seat = $before->turn->seat;
        $isNewTurn = $after->turn->seat !== $seat || array_intersect(['bonusTurn', 'turnSkipped'], $types) !== [];

        if (!$isNewTurn) {
            return;
        }

        // Le tour qui finit compte, sauf le tour en plus d'un Sprint double.
        if (!$before->turn->bonus) {
            $this->played[$seat] = true;
        }

        $afterBonus = false;

        foreach ($table->events as $event) {
            $type = $event->type->value;

            // Un tour sauté qui suit « bonusTurn » est le tour en plus : il ne compte pas.
            if ($type === 'turnSkipped' && !$afterBonus) {
                $this->startTurn($after);
                $this->played[intdiv($event->playerId, 10)] = true;
            }

            $afterBonus = $type === 'bonusTurn';
        }

        if (!$after->turn->bonus) {
            $this->startTurn($after);
        }
    }

    /**
     * Un tour commence dans l'ordre des places : si tous les joueurs en jeu ont déjà
     * joué, c'est le début d'un nouveau tour complet.
     */
    private function startTurn(GameState $state): void
    {
        foreach ($state->players as $seat => $player) {
            if ($player->rank === null && !$player->left && !isset($this->played[$seat])) {
                return;
            }
        }

        $this->round++;
        $this->played = [];
        $this->started[] = $this->round;
    }
}
