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

        $playerId = $this->db->table('players')->insert([
            'game_id' => $gameId,
            'seat' => $seat,
            'name' => $name,
            'name_key' => self::nameKey($name),
            'token_hash' => self::hash($token),
        ])['id'];

        foreach (array_keys(GameRules::CHARACTERS) as $pawn) {
            $this->db->table('pawns')->insert(['player_id' => $playerId, 'pawn' => $pawn]);
        }

        return ['playerId' => $playerId, 'token' => $token];
    }

    /**
     * Un joueur parti n'est plus reconnu : son jeton ne vaut plus rien.
     */
    public function findByToken(#[\SensitiveParameter] string $token): ?PlayerIdentity
    {
        $row = $this->db->table('players')
            ->select('id', 'game_id')
            ->where('token_hash', '=', self::hash($token))
            ->where('left_at', 'IS NULL')
            ->first();

        return $row === null ? null : new PlayerIdentity($row['id'], $row['game_id']);
    }

    public function isNameTaken(int $gameId, string $name): bool
    {
        $row = $this->db->table('players')
            ->select('id')
            ->where('game_id', '=', $gameId)
            ->where('name_key', '=', self::nameKey($name))
            ->first();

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
