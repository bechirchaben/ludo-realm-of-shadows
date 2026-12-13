<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Turn;
use Ludo\Rules\TurnStep;

/**
 * Lit et enregistre l'état des parties (tables games, players et pawns).
 */
final class GameRepository
{
    /** Avec plus d'un milliard de codes possibles, un second essai est déjà très rare. */
    private const int MAX_CODE_ATTEMPTS = 10;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Crée une partie vide, en version 1, et renvoie son identifiant.
     */
    public function create(): int
    {
        for ($attempt = 0; $attempt < self::MAX_CODE_ATTEMPTS; $attempt++) {
            // Code déjà utilisé : aucune ligne n'est créée, on en tire un autre.
            $row = $this->db->fetchOne(
                'INSERT INTO games (code) VALUES (?) ON CONFLICT (code) DO NOTHING RETURNING id',
                [GameCode::generate()],
            );

            if ($row !== null) {
                return $row['id'];
            }
        }

        throw new \RuntimeException('Aucun code de partie libre trouvé.');
    }

    /**
     * Trouve une partie par son code et la verrouille jusqu'à la fin de la
     * transaction : deux arrivées en même temps passent l'une après l'autre.
     */
    public function lockByCode(string $code): ?int
    {
        return $this->db->fetchOne('SELECT id FROM games WHERE code = ? FOR UPDATE', [$code])['id'] ?? null;
    }

    /**
     * Verrouille une partie jusqu'à la fin de la transaction, comme lockByCode().
     */
    public function lock(int $gameId): void
    {
        $this->db->run('SELECT id FROM games WHERE id = ? FOR UPDATE', [$gameId]);
    }

    /**
     * Charge toute la partie en UNE requête : l'état lu est donc cohérent, même
     * si un autre joueur enregistre un coup au même moment.
     */
    public function load(int $gameId): ?GameRecord
    {
        $rows = $this->db->fetchAll(
            'SELECT g.*, p.id AS player_id, p.seat, p.name, p.rank, w.pawn, w.progress
             FROM games g
             JOIN players p ON p.game_id = g.id
             JOIN pawns w ON w.player_id = p.id
             WHERE g.id = ?
             ORDER BY p.seat, w.pawn',
            [$gameId],
        );

        if ($rows === []) {
            return null;
        }

        $players = [];

        // Une ligne par personnage : on regroupe par joueur.
        foreach ($rows as $row) {
            $seat = $row['seat'];
            $players[$seat] ??= new PlayerState($row['player_id'], $seat, $row['name'], [], $row['rank']);
            $players[$seat]->pawns[] = $row['progress'];
        }

        $game = $rows[0];
        $turn = $game['turn_seat'] === null ? null : new Turn(
            $game['turn_seat'],
            $game['turn_deadline_ms'],
            TurnStep::from($game['turn_step']),
            $game['turn_face'],
            $game['turn_sixes'],
        );

        return new GameRecord($game['id'], $game['code'], $game['version'], new GameState(
            GameStatus::from($game['status']),
            $players,
            $turn,
            $game['last_roll_seat'],
            $game['last_roll_face'],
        ));
    }

    /**
     * Enregistre le nouvel état, seulement si la partie n'a pas changé depuis sa
     * lecture (verrouillage optimiste). À appeler dans une transaction.
     *
     * @return bool faux si quelqu'un d'autre a été plus rapide : rien n'est modifié
     */
    public function save(GameRecord $before, GameState $after): bool
    {
        $turn = $after->turn;
        $updated = $this->db->run(
            'UPDATE games
             SET version = version + 1, status = ?, turn_seat = ?, turn_step = ?, turn_face = ?, turn_sixes = ?,
                 turn_deadline_ms = ?, last_roll_seat = ?, last_roll_face = ?, updated_at = now()
             WHERE id = ? AND version = ?',
            [
                $after->status->value,
                $turn?->seat,
                $turn?->step->value,
                $turn?->face,
                $turn?->sixesInARow ?? 0,
                $turn?->deadlineMs,
                $after->lastRollSeat,
                $after->lastRollFace,
                $before->id,
                $before->version,
            ],
        )->rowCount();

        if ($updated === 0) {
            return false;
        }

        foreach ($after->players as $seat => $player) {
            $this->savePlayer($before->state->players[$seat], $player);
        }

        return true;
    }

    /**
     * Enregistre seulement ce qui a changé pour ce joueur.
     */
    private function savePlayer(PlayerState $before, PlayerState $after): void
    {
        if ($after->rank !== $before->rank) {
            $this->db->run('UPDATE players SET rank = ? WHERE id = ?', [$after->rank, $after->id]);
        }

        foreach ($after->pawns as $pawn => $progress) {
            if ($progress !== $before->pawns[$pawn]) {
                $this->db->run(
                    'UPDATE pawns SET progress = ? WHERE player_id = ? AND pawn = ?',
                    [$progress, $after->id, $pawn],
                );
            }
        }
    }
}
