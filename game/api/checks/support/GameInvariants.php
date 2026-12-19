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
     * @param bool $loadedFace la face vient d'un Dé pipé : un 6 ne donne pas de relance,
     *        et le Cheval ne trotte pas
     * @param bool $pit le personnage est tombé dans une Fosse piégée : pas de relance
     */
    public function validMove(GameState $before, Table $table, bool $loadedFace = false, bool $pit = false): void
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
        $this->check->true(!$data['trot'] || !$loadedFace, 'pas de trot avec un Dé pipé');
        // Avec un vrai lancer, le Cheval trotte dès que la case en plus est permise.
        $this->check->same($this->trotExpected($before, $table, $loadedFace), $data['trot'], 'trot quand il est permis');

        $path = $this->walk($data['from'], $face + (int) $data['trot']);
        $this->check->same(end($path), $data['to'], 'case atteinte');
        $blocked = $this->blockedSteps($before, $seat, $path);

        if ($data['jump']) {
            // Saut d'obstacle : le Cheval, pouvoir libre, un seul blocage passé, pas
            // d'arrêt dessus, et aucun autre moyen de jouer ce personnage.
            $this->check->same([0, false], [$data['pawn'], $before->turn->powerUsed], 'saut : Cheval, pouvoir libre');
            $this->check->true(count($blocked) === 1 && $blocked[0] < count($path) - 1, 'saut : un seul blocage passé');
            $this->check->true($this->isStuckWithoutJump($before, $data['from'], $face, $loadedFace), 'saut : seul moyen de jouer');
            $this->check->true(!$this->isSameTurn($table, $seat) || $table->state->turn->powerUsed, 'saut : pouvoir utilisé');
        } else {
            $this->check->same([], $blocked, 'aucun blocage traversé');
        }

        $this->check->same(
            $this->expectedEncounters($before, $data['to']),
            [$data['captured'], $data['resisted']],
            'captures et armures',
        );

        $square = Board::circuitSquare($seat, $data['to']);
        // Une Case à pics a pu le faire repartir de cette case : il n'y est alors plus.
        $arrivals = $square === null ? 1 : $this->countBySquare($table->state, $seat)[$square] ?? 0;
        $this->check->true($arrivals <= 2, "au plus deux sur la case d'arrivée");

        $hasFinished = in_array('finished', $table->eventTypes(), true);
        $this->check->same(
            !$hasFinished && !$pit && (($face === 6 && !$loadedFace) || $data['captured'] !== []),
            $data['extraRoll'],
            'relance annoncée',
        );
        $this->check->same($data['extraRoll'], $this->isSameTurn($table, $seat), 'relance donnée');
    }

    /**
     * Le même tour continue-t-il ? Un tour en plus (Sprint double) garde la même
     * place, mais c'est un tour neuf : le dé n'y a pas encore été lancé.
     */
    private function isSameTurn(Table $table, int $seat): bool
    {
        return $table->activeSeat() === $seat && $table->state->turn->hasRolled;
    }

    /**
     * Le Cheval (personnage 0) du joueur actif ne peut pas jouer sans sauter : son
     * trajet normal, et celui du trot s'il y a droit (pas avec un Dé pipé), passent
     * par un blocage adverse ou finissent sur une case où il a déjà deux alliés.
     */
    private function isStuckWithoutJump(GameState $before, int $from, int $face, bool $loadedFace): bool
    {
        $paths = [$this->walk($from, $face)];

        if ($this->mayTrot($from, $face, $loadedFace)) {
            $paths[] = $this->walk($from, $face + 1);
        }

        foreach ($paths as $path) {
            if ($this->isFree($before, $path, false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Le Cheval (personnage 0) devait-il trotter ? Seulement avec un vrai lancer de
     * 1, 3 ou 5, si la case en plus est sur le circuit et si le trajet plus long est
     * permis (avec un saut : un seul blocage passé, pas d'arrêt dessus).
     */
    private function trotExpected(GameState $before, Table $table, bool $loadedFace): bool
    {
        $data = $table->events[0]->data;

        if ($data['pawn'] !== 0 || !$this->mayTrot($data['from'], $before->turn->face, $loadedFace)) {
            return false;
        }

        return $this->isFree($before, $this->walk($data['from'], $before->turn->face + 1), $data['jump']);
    }

    /**
     * Le trot est-il possible, sans regarder les autres personnages ?
     */
    private function mayTrot(?int $from, int $face, bool $loadedFace): bool
    {
        return !$loadedFace && $from !== null && $face % 2 === 1 && $from + $face + 1 <= 54;
    }

    /**
     * Le Cheval du joueur actif peut-il suivre ce trajet ? Sans saut : aucun blocage
     * adverse. Avec : exactement un, pas sur la case d'arrivée. Dans les deux cas,
     * moins de deux alliés sur la case d'arrivée.
     *
     * @param list<int> $path
     */
    private function isFree(GameState $before, array $path, bool $jump): bool
    {
        $seat = $before->turn->seat;
        $square = Board::circuitSquare($seat, end($path));
        // Le Cheval lui-même ne compte pas : après un recul, il peut revenir d'où il vient.
        $allies = $square === null ? 0 : count(array_filter(
            $before->players[$seat]->pawns,
            fn (?int $progress, int $pawn) => $pawn !== 0 && Board::circuitSquare($seat, $progress) === $square,
            ARRAY_FILTER_USE_BOTH,
        ));
        $blocked = $this->blockedSteps($before, $seat, $path);
        $isPassable = $jump ? count($blocked) === 1 && $blocked[0] < count($path) - 1 : $blocked === [];

        return $isPassable && $allies < 2;
    }

    /**
     * Rang des étapes du trajet qui tombent sur un blocage d'un autre joueur.
     *
     * @param list<int> $path
     * @return list<int>
     */
    private function blockedSteps(GameState $state, int $seat, array $path): array
    {
        $blocked = [];

        foreach ($path as $step => $progress) {
            $square = Board::circuitSquare($seat, $progress);

            foreach (array_keys($state->players) as $other) {
                $count = $square === null ? 0 : $this->countBySquare($state, $other)[$square] ?? 0;

                if ($other !== $seat && $count >= 2) {
                    $blocked[] = $step;
                    break;
                }
            }
        }

        return $blocked;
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
