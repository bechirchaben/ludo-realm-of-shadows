<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Rules\GameEvent;

/**
 * Historique des parties (table actions) : une ligne par événement.
 *
 * Les informations cachées (cartes piochées, carte volée, ordre du paquet) sont
 * rangées à part, dans la colonne « secret », et filtrées à l'envoi selon le
 * joueur qui lit : elles ne peuvent pas partir par erreur avec le reste.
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
                'INSERT INTO actions (game_id, player_id, type, version, data, secret, automatic)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $gameId,
                    $event->playerId,
                    $event->type->value,
                    $version,
                    // (object) : sans données, on veut {} et non [].
                    json_encode((object) $event->data, JSON_THROW_ON_ERROR),
                    json_encode([
                        'fields' => (object) $event->secret,
                        'readers' => $event->readers,
                        'replay' => (object) $event->replay,
                    ], JSON_THROW_ON_ERROR),
                    $event->type->isAutomatic(),
                ],
            );
        }
    }

    /**
     * Événements après une version, du plus ancien au plus récent, tels que ce
     * joueur a le droit de les voir.
     *
     * @param int $until version de l'état envoyé avec : les événements encore plus
     *        récents seront donnés à la demande suivante
     * @param int $readerId joueur qui lit
     * @return list<array<string, mixed>>
     */
    public function findBetween(int $gameId, int $since, int $until, int $readerId): array
    {
        if ($since >= $until) {
            return [];
        }

        // On prend les plus récents (DESC), puis on les remet dans l'ordre.
        $rows = array_reverse($this->db->fetchAll(
            'SELECT type, version, player_id, data, secret FROM actions
             WHERE game_id = ? AND version > ? AND version <= ?
             ORDER BY version DESC, id DESC
             LIMIT ?',
            [$gameId, $since, $until, self::MAX_EVENTS],
        ));

        return array_map(function (array $row) use ($readerId): array {
            $common = ['type' => $row['type'], 'version' => $row['version'], 'playerId' => $row['player_id']];
            $data = json_decode($row['data'], true, 512, JSON_THROW_ON_ERROR);

            return $common + $data + $this->secretFields($row['secret'], $readerId);
        }, $rows);
    }

    /**
     * Champs secrets d'un événement : leur valeur pour les joueurs qui ont le droit
     * de la voir, null pour les autres. Les données de rejeu ne sont jamais envoyées.
     *
     * @return array<string, mixed>
     */
    private function secretFields(string $json, int $readerId): array
    {
        $secret = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $fields = $secret['fields'] ?? [];
        $canRead = in_array($readerId, $secret['readers'] ?? [], true);

        return $canRead ? $fields : array_fill_keys(array_keys($fields), null);
    }
}
