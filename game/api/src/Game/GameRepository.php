<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Http\ApiError;
use Ludo\Rules\Cards\Card;
use Ludo\Rules\GameState;
use Ludo\Rules\GameStatus;
use Ludo\Rules\PlayerState;
use Ludo\Rules\Turn;
use Ludo\Rules\TurnStep;

/**
 * Lit et enregistre l'état des parties (tables games, players et pawns). Les cartes
 * (paquet, défausse, mains) sont rangées en JSON : des listes de noms de cartes.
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
     * Verrouille la partie dont celle-ci est la relance, s'il y en a une. Toujours
     * AVANT lock() : si chacun verrouille l'ancienne partie puis la nouvelle, deux
     * demandes ne peuvent pas s'attendre l'une l'autre.
     */
    public function lockPrevious(int $gameId): void
    {
        $this->db->run('SELECT id FROM games WHERE next_game_id = ? FOR UPDATE', [$gameId]);
    }

    /**
     * Note la partie créée par « Relancer ». L'ancienne doit être verrouillée.
     */
    public function setNextGame(int $gameId, int $nextGameId): void
    {
        $this->db->run('UPDATE games SET next_game_id = ? WHERE id = ?', [$nextGameId, $gameId]);
    }

    /**
     * Supprime une partie que tout le monde a quittée ; joueurs et historique
     * suivent. La partie dont elle était la relance change de version, pour que
     * les navigateurs voient qu'il n'y a plus de relance. À appeler après
     * lockPrevious() et lock().
     */
    public function delete(int $gameId): void
    {
        $this->db->run(
            'UPDATE games SET next_game_id = NULL, version = version + 1, updated_at = now() WHERE next_game_id = ?',
            [$gameId],
        );
        $this->db->run('DELETE FROM games WHERE id = ?', [$gameId]);
    }

    /**
     * Charge toute la partie en UNE requête : l'état lu est donc cohérent, même
     * si un autre joueur enregistre un coup au même moment. Les joueurs partis de
     * la salle d'attente n'ont plus de place : ils n'en font plus partie.
     */
    public function load(int $gameId): ?GameRecord
    {
        $rows = $this->db->fetchAll(
            'SELECT g.*, p.id AS player_id, p.seat, p.name, p.rank, p.left_at IS NOT NULL AS has_left,
                    p.hand, p.cursed, w.pawn, w.progress
             FROM games g
             JOIN players p ON p.game_id = g.id AND p.seat IS NOT NULL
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
            $players[$seat] ??= new PlayerState(
                $row['player_id'],
                $seat,
                $row['name'],
                [],
                $row['rank'],
                $row['has_left'],
                self::cards($row['hand']),
                $row['cursed'],
            );
            $players[$seat]->pawns[] = $row['progress'];
        }

        $game = $rows[0];
        $turn = $game['turn_seat'] === null ? null : new Turn(
            $game['turn_seat'],
            $game['turn_deadline_ms'],
            TurnStep::from($game['turn_step']),
            $game['turn_face'],
            $game['turn_sixes'],
            $game['turn_rolled'],
            $game['turn_power_used'],
            $game['turn_card_played'],
            $game['turn_loaded_face'],
            $game['turn_bonus'],
            $game['turn_sprint_pending'],
        );

        return new GameRecord($game['id'], $game['code'], $game['version'], new GameState(
            GameStatus::from($game['status']),
            $players,
            $turn,
            $game['last_roll_seat'],
            $game['last_roll_face'],
            $game['deck'] === null ? null : self::cards($game['deck']),
            $game['discard'] === null ? [] : self::cards($game['discard']),
        ), $game['next_game_id']);
    }

    /**
     * Comme load(), pour un joueur qui fait une demande. Il a pu partir juste après
     * la lecture de son jeton (et sa partie être supprimée avec lui) : il reçoit
     * alors la même réponse que pour ses demandes suivantes.
     */
    public function loadFor(PlayerIdentity $player): GameRecord
    {
        $game = $this->load($player->gameId);

        if ($game?->state->presentPlayer($player->playerId) === null) {
            throw ApiError::unauthenticated();
        }

        return $game;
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
                 turn_rolled = ?, turn_power_used = ?, turn_card_played = ?, turn_loaded_face = ?, turn_bonus = ?,
                 turn_sprint_pending = ?, turn_deadline_ms = ?, last_roll_seat = ?, last_roll_face = ?,
                 deck = ?::jsonb, discard = ?::jsonb, updated_at = now()
             WHERE id = ? AND version = ?',
            [
                $after->status->value,
                $turn?->seat,
                $turn?->step->value,
                $turn?->face,
                $turn?->sixesInARow ?? 0,
                $turn?->hasRolled ?? false,
                $turn?->powerUsed ?? false,
                $turn?->cardPlayed ?? false,
                $turn?->loadedFace,
                $turn?->bonus ?? false,
                $turn?->sprintPending ?? false,
                $turn?->deadlineMs,
                $after->lastRollSeat,
                $after->lastRollFace,
                $after->deck === null ? null : self::json($after->deck),
                $after->deck === null ? null : self::json($after->discard),
                $before->id,
                $before->version,
            ],
        )->rowCount();

        if ($updated === 0) {
            return false;
        }

        foreach ($before->state->players as $seat => $player) {
            if (isset($after->players[$seat])) {
                $this->savePlayer($player, $after->players[$seat]);
            } else {
                $this->freeSeat($player->id);
            }
        }

        return true;
    }

    /**
     * Rend la place et le nom d'un joueur parti de la salle d'attente. Sa ligne
     * reste, car l'historique la cite.
     */
    private function freeSeat(int $playerId): void
    {
        $this->db->run(
            'UPDATE players SET seat = NULL, name_key = NULL, left_at = now() WHERE id = ?',
            [$playerId],
        );
    }

    /**
     * Enregistre seulement ce qui a changé pour ce joueur.
     */
    private function savePlayer(PlayerState $before, PlayerState $after): void
    {
        if ($after->rank !== $before->rank) {
            $this->db->run('UPDATE players SET rank = ? WHERE id = ?', [$after->rank, $after->id]);
        }

        if ($after->left && !$before->left) {
            $this->db->run('UPDATE players SET left_at = now() WHERE id = ?', [$after->id]);
        }

        if ($after->hand !== $before->hand || $after->cursed !== $before->cursed) {
            $this->db->run(
                'UPDATE players SET hand = ?::jsonb, cursed = ? WHERE id = ?',
                [self::json($after->hand), $after->cursed, $after->id],
            );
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

    /**
     * Liste de cartes lue dans la base (JSON).
     *
     * @return list<Card>
     */
    private static function cards(string $json): array
    {
        return Card::fromNames(json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Liste de cartes à enregistrer dans la base (JSON).
     *
     * @param list<Card> $cards
     */
    private static function json(array $cards): string
    {
        return json_encode(Card::names($cards), JSON_THROW_ON_ERROR);
    }
}
