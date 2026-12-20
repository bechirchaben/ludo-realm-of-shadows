<?php

declare(strict_types=1);

namespace Ludo\Game;

use App\Lib\Database\Database;
use Ludo\Rules\GameEvent;

/**
 * Historique des parties (table actions) : une ligne par événement.
 *
 * Les informations cachées (cartes piochées, carte volée, ordre du paquet, et la
 * nuit la version de chaque joueur) sont rangées à part, dans la colonne
 * « secret », et filtrées à l'envoi selon le joueur qui lit (GameEvent::visible) :
 * elles ne peuvent pas partir par erreur avec le reste. La nuit, la colonne « data »
 * ne garde que la version la plus cachée.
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
            // Structure définie par GameEvent::storedSecret() ; (object) : sans contenu,
            // on veut {} et non [] (les versions sont rangées par joueur : {"30": {...}}).
            $secret = $event->storedSecret();
            $secret['fields'] = (object) $secret['fields'];
            $secret['replay'] = (object) $secret['replay'];
            $secret['views'] = (object) $secret['views'];

            $this->db->run(
                'INSERT INTO actions (game_id, player_id, type, version, data, secret, automatic)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [
                    $gameId,
                    $event->playerId,
                    $event->type->value,
                    $version,
                    // Jamais $event->data, qui peut contenir la vérité cachée : la version
                    // la plus cachée (storedData). (object) : sans données, on veut {} et non [].
                    json_encode((object) $event->storedData(), JSON_THROW_ON_ERROR),
                    json_encode($secret, JSON_THROW_ON_ERROR),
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
            $secret = json_decode($row['secret'], true, 512, JSON_THROW_ON_ERROR);

            return $common + GameEvent::visible($data, $secret, $readerId);
        }, $rows);
    }
}
