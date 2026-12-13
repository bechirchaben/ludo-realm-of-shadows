<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Rules\GameEvent;

/**
 * Historique des parties (table actions) : une ligne par événement.
 */
final class ActionRepository
{
    /** Nombre maximum d'événements donnés à un navigateur. */
    private const int MAX_EVENTS = 50;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Ajoute des événements. À appeler dans la transaction qui change la partie.
     *
     * @param list<GameEvent> $events
     */
    public function add(int $gameId, int $version, array $events): void
    {
        foreach ($events as $event) {
            $this->db->run(
                'INSERT INTO actions (game_id, player_id, type, version, data, automatic) VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $gameId,
                    $event->playerId,
                    $event->type->value,
                    $version,
                    // (object) : sans données, on veut {} et non [].
                    json_encode((object) $event->data, JSON_THROW_ON_ERROR),
                    $event->type->isAutomatic(),
                ],
            );
        }
    }

    /**
     * Événements après une version, du plus ancien au plus récent.
     *
     * @param int $until version de l'état envoyé avec : les événements encore plus
     *        récents seront donnés à la demande suivante
     * @return list<array<string, mixed>>
     */
    public function findBetween(int $gameId, int $since, int $until): array
    {
        if ($since >= $until) {
            return [];
        }

        // On prend les plus récents (DESC), puis on les remet dans l'ordre.
        $rows = array_reverse($this->db->fetchAll(
            'SELECT type, version, player_id, data FROM actions
             WHERE game_id = ? AND version > ? AND version <= ?
             ORDER BY version DESC, id DESC
             LIMIT ?',
            [$gameId, $since, $until, self::MAX_EVENTS],
        ));

        return array_map(fn (array $row) => [
            'type' => $row['type'],
            'version' => $row['version'],
            'playerId' => $row['player_id'],
        ] + json_decode($row['data'], true, 512, JSON_THROW_ON_ERROR), $rows);
    }
}
