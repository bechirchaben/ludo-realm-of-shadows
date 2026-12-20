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
            foreach (BoardModel::countBySquare($state, $seat) as $square => $count) {
                $this->check->true($count <= 2, "au plus deux personnages de la place $seat en case $square");
            }
        }
    }

    /**
     * Vérifie le déplacement qui vient d'être joué sur cette table.
     *
     * @param GameState $before état juste avant le déplacement
     * @param bool $loadedFace la face vient d'un Dé pipé : un 6 ne donne pas de relance,
     *        le Cheval ne trotte pas et le Voleur n'avance pas plus vite la nuit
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
        // Avec un vrai lancer, le Cheval trotte (et la nuit le Voleur file) dès que c'est permis.
        $bonus = $this->expectedBonus($before, $table, $loadedFace);
        $this->check->same([$bonus === 1, $bonus === 2], [$data['trot'], $data['shadow']], "trot et Marche de l'ombre");

        $path = BoardModel::walk($data['from'], $face + $bonus);
        $this->check->same(end($path), $data['to'], 'case atteinte');
        $blocked = BoardModel::blockedSteps($before, $seat, $path);

        if ($data['jump']) {
            // Saut d'obstacle : de jour, le Cheval, pouvoir libre, un seul blocage passé,
            // pas d'arrêt dessus, et aucun autre moyen de jouer ce personnage.
            $jumper = [$data['pawn'], $before->turn->powerUsed, BoardModel::isNight($before)];
            $this->check->same([0, false, false], $jumper, 'saut : Cheval, pouvoir libre, de jour');
            $this->check->true(count($blocked) === 1 && $blocked[0] < count($path) - 1, 'saut : un seul blocage passé');
            $isStuck = $this->isStuckWithoutJump($before, $data['from'], $face, $loadedFace);
            $this->check->true($isStuck, 'saut : seul moyen de jouer');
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
        $arrivals = $square === null ? 1 : BoardModel::countBySquare($table->state, $seat)[$square] ?? 0;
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
        $paths = [BoardModel::walk($from, $face)];

        if (!$loadedFace && $face % 2 === 1 && $from + $face + 1 <= 54) {
            $paths[] = BoardModel::walk($from, $face + 1);
        }

        foreach ($paths as $path) {
            if (BoardModel::isFree($before, 0, $path, false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Cases en plus de la face qu'il fallait jouer : 1 pour le trot du Cheval
     * (personnage 0) avec un 1, un 3 ou un 5 ; 2 pour le Voleur (personnage 3) la
     * nuit. Jamais avec un Dé pipé, seulement si l'arrivée reste au plus à 54 et si
     * le trajet plus long est permis (avec un saut : un seul blocage passé).
     */
    private function expectedBonus(GameState $before, Table $table, bool $loadedFace): int
    {
        $data = $table->events[0]->data;
        $face = $before->turn->face;
        $from = $data['from'];
        $bonus = match (true) {
            $data['pawn'] === 0 && $face % 2 === 1 => 1,
            $data['pawn'] === 3 && BoardModel::isNight($before) => 2,
            default => 0,
        };

        if ($loadedFace || $bonus === 0 || $from === null || $from + $face + $bonus > 54) {
            return 0;
        }

        $isFree = BoardModel::isFree($before, $data['pawn'], BoardModel::walk($from, $face + $bonus), $data['jump']);

        return $isFree ? $bonus : 0;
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
}
