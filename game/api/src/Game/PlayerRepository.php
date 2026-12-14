<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Rules\GameRules;

/**
 * Crée les joueurs et les retrouve par leur jeton.
 */
final class PlayerRepository
{
    private const int TOKEN_BYTES = 32;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Ajoute un joueur et ses 4 personnages à l'écurie. À appeler dans une transaction.
     *
     * @return array{playerId: int, token: string} le jeton n'est connu qu'ici, la base garde son empreinte
     */
    public function add(int $gameId, int $seat, string $name): array
    {
        $token = bin2hex(random_bytes(self::TOKEN_BYTES));

        $playerId = $this->db->fetchOne(
            'INSERT INTO players (game_id, seat, name, name_key, token_hash) VALUES (?, ?, ?, ?, ?) RETURNING id',
            [$gameId, $seat, $name, self::nameKey($name), self::hash($token)],
        )['id'];

        foreach (array_keys(GameRules::CHARACTERS) as $pawn) {
            $this->db->run('INSERT INTO pawns (player_id, pawn) VALUES (?, ?)', [$playerId, $pawn]);
        }

        return ['playerId' => $playerId, 'token' => $token];
    }

    /**
     * Un joueur parti n'est plus reconnu : son jeton ne vaut plus rien.
     */
    public function findByToken(#[\SensitiveParameter] string $token): ?PlayerIdentity
    {
        $row = $this->db->fetchOne(
            'SELECT id, game_id FROM players WHERE token_hash = ? AND left_at IS NULL',
            [self::hash($token)],
        );

        return $row === null ? null : new PlayerIdentity($row['id'], $row['game_id']);
    }

    public function isNameTaken(int $gameId, string $name): bool
    {
        $row = $this->db->fetchOne(
            'SELECT id FROM players WHERE game_id = ? AND name_key = ?',
            [$gameId, self::nameKey($name)],
        );

        return $row !== null;
    }

    /**
     * Forme du nom qui sert à comparer sans tenir compte des majuscules.
     */
    private static function nameKey(string $name): string
    {
        return mb_strtolower($name, 'UTF-8');
    }

    private static function hash(#[\SensitiveParameter] string $token): string
    {
        return hash('sha256', $token);
    }
}
