<?php

declare(strict_types=1);

namespace Ludo\Checks;

use Ludo\Rules\Board;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\MoveFinder;

/**
 * Ce qui doit rester vrai dans n'importe quelle partie, quels que soient les choix
 * des joueurs. Le trajet des personnages est recalculé ici pas à pas, sans utiliser
 * celui du moteur : une erreur du moteur ne peut donc pas se cacher elle-même.
 */
final class GameInvariants
{
    public function __construct(private readonly Checker $check)
    {
    }

    /**
     * Une règle respectée à chaque instant : les joueurs ne peuvent pas être tous
     * bloqués. Au moins un joueur en course peut jouer au moins une face.
     */
    public function someoneCanMove(GameState $state): void
    {
        if ($state->status !== GameStatus::Playing) {
            return;
        }

        foreach ($state->players as $player) {
            for ($face = 1; $face <= 6 && $player->rank === null; $face++) {
                if (MoveFinder::all($state, $player, $face) !== []) {
                    return;
                }
            }
        }

        throw new \RuntimeException('Tous les joueurs sont bloqués : ' . json_encode($state->players));
    }

    /**
     * Au plus deux personnages d'un même joueur par case du circuit.
     */
    public function atMostTwoPerSquare(GameState $state): void
    {
        foreach ($state->players as $seat => $player) {
            foreach ($this->countBySquare($state, $seat) as $square => $count) {
                $this->check->true($count <= 2, "au plus deux personnages de la place $seat en case $square");
            }
        }
    }

    /**
     * Vérifie le déplacement qui vient d'être joué sur cette table.
     *
     * @param GameState $before état juste avant le déplacement
     */
    public function validMove(GameState $before, Table $table): void
    {
        $data = $table->events[0]->data;
        $seat = $before->turn->seat;
        $face = $before->turn->face;

        $isProposed = false;

        foreach ($before->moves() as $move) {
            $preview = get_object_vars($move);
            $isProposed = $isProposed || $preview === array_intersect_key($data, $preview);
        }

        $this->check->true($isProposed, 'coup joué = déplacement proposé');
        $this->check->true(!$data['trot'] || ($data['pawn'] === 0 && $face % 2 === 1), 'trot du Cheval, face impaire');

        $path = $this->walk($data['from'], $face + (int) $data['trot']);
        $this->check->same(end($path), $data['to'], 'case atteinte');

        foreach ($path as $progress) {
            $square = Board::circuitSquare($seat, $progress);

            foreach (array_keys($before->players) as $other) {
                $count = $square === null ? 0 : $this->countBySquare($before, $other)[$square] ?? 0;
                $this->check->true($other === $seat || $count < 2, 'aucun blocage traversé');
            }
        }

        $this->check->same(
            $this->expectedEncounters($before, $data['to']),
            [$data['captured'], $data['resisted']],
            'captures et armures',
        );

        $square = Board::circuitSquare($seat, $data['to']);
        $arrivals = $square === null ? 1 : $this->countBySquare($table->state, $seat)[$square];
        $this->check->true($arrivals <= 2, "au plus deux sur la case d'arrivée");

        $hasFinished = in_array('finished', $table->eventTypes(), true);
        $this->check->same(
            !$hasFinished && ($face === 6 || $data['captured'] !== []),
            $data['extraRoll'],
            'relance annoncée',
        );
        $this->check->same($data['extraRoll'], $table->activeSeat() === $seat, 'relance donnée');
    }

    /**
     * Trajet pas à pas : en 54 avec plus d'un pas à faire, il fait demi-tour.
     *
     * @return list<int>
     */
    private function walk(?int $from, int $steps): array
    {
        if ($from === null) {
            return [0];
        }

        if ($from >= 55) {
            return [$from + 1];
        }

        $path = [];
        $direction = $from === 54 && $steps > 1 ? -1 : 1;

        for ($position = $from; $steps > 0; $steps--) {
            $position += $direction;
            $path[] = $position;

            if ($position === 54 && $steps - 1 > 1) {
                $direction = -1;
            }
        }

        return $path;
    }

    /**
     * Adversaires capturés puis épargnés si le joueur actif arrive sur cette case :
     * un Chevalier (personnage 1) n'est capturé qu'avec un 6.
     *
     * @return array{list<array{playerId: int, pawn: int}>, list<array{playerId: int, pawn: int}>}
     */
    private function expectedEncounters(GameState $before, int $to): array
    {
        $encounters = [[], []];
        $square = Board::circuitSquare($before->turn->seat, $to);

        foreach ($before->players as $seat => $player) {
            foreach ($player->pawns as $pawn => $progress) {
                if (
                    $square !== null
                    && !Board::isSafeSquare($square)
                    && $seat !== $before->turn->seat
                    && Board::circuitSquare($seat, $progress) === $square
                ) {
                    $isSaved = $pawn === 1 && $before->turn->face !== 6;
                    $encounters[(int) $isSaved][] = ['playerId' => $player->id, 'pawn' => $pawn];
                }
            }
        }

        return $encounters;
    }

    /**
     * @return array<int, int> nombre de personnages de cette place sur chaque case du circuit
     */
    private function countBySquare(GameState $state, int $seat): array
    {
        $counts = [];

        foreach ($state->players[$seat]->pawns as $progress) {
            $square = Board::circuitSquare($seat, $progress);

            if ($square !== null) {
                $counts[$square] = ($counts[$square] ?? 0) + 1;
            }
        }

        return $counts;
    }
}
