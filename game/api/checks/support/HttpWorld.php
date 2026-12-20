<?php

declare(strict_types=1);

namespace Ludo\Checks;

use App\Lib\Database\Database;

/**
 * De quoi vérifier l'API de bout en bout : un client HTTP, et la base pour
 * préparer une situation (positions, échéance). L'API n'a aucune « porte »
 * réservée aux essais : le dé reste toujours le vrai.
 */
final class HttpWorld
{
    /** @var list<int> parties créées ici, à supprimer à la fin */
    private array $gameIds = [];

    public function __construct(
        public readonly ApiClient $api,
        public readonly Database $db,
        public readonly Checker $check,
    ) {
    }

    /**
     * Crée une partie avec ce nombre de joueurs, sans la lancer.
     *
     * @return array{id: int, code: string, tokens: list<string>, players: list<int>} joueurs dans l'ordre des places
     */
    public function newGame(int $playerCount): array
    {
        $first = $this->api->call('POST', '/games', null, ['name' => 'Joueur 1']);
        $this->check->same(201, $first['status'], 'création');
        $game = [
            'id' => $first['json']['game']['id'],
            'code' => $first['json']['game']['code'],
        ];
        $this->gameIds[] = $game['id'];
        // Les joueurs n'arrivent pas dans l'ordre des places : on les range par place.
        $bySeat = [1 => $first['json']];

        for ($number = 2; $number <= $playerCount; $number++) {
            $next = $this->api->call('POST', '/games/join', null, ['code' => $game['code'], 'name' => "Joueur $number"]);
            $this->check->same(200, $next['status'], "arrivée du joueur $number");
            $seats = array_column($next['json']['game']['players'], 'seat', 'id');
            $bySeat[$seats[$next['json']['playerId']]] = $next['json'];
        }

        ksort($bySeat);
        $game['tokens'] = array_column($bySeat, 'token');
        $game['players'] = array_column($bySeat, 'playerId');

        return $game;
    }

    /**
     * Crée une partie et la lance : sa version vaut le nombre de joueurs + 1.
     *
     * @return array{id: int, code: string, tokens: list<string>, players: list<int>} comme newGame()
     */
    public function newStartedGame(int $playerCount): array
    {
        $game = $this->newGame($playerCount);
        $this->check->same(204, $this->start($game)['status'], 'lancement');

        return $game;
    }

    /**
     * Partie finie, avec de vrais déplacements : le joueur actif rentre son dernier
     * personnage, jusqu'à ce qu'il n'en reste qu'un. Le classement suit donc les
     * places : le joueur 0 est premier.
     *
     * @return array{id: int, code: string, tokens: list<string>, players: list<int>} comme newGame()
     */
    public function newFinishedGame(int $playerCount): array
    {
        $game = $this->newStartedGame($playerCount);

        for ($player = 0; $player < $playerCount - 1; $player++) {
            $this->finishNow($game, $player);
        }

        $this->check->same('finished', $this->state($game)['status'], 'partie finie');

        return $game;
    }

    /**
     * Le joueur actif rentre son dernier personnage : il est classé.
     */
    public function finishNow(array $game, int $player): void
    {
        $this->setPawns($game['players'][$player], [59, 60, 60, 60]);
        $this->setFaceToPlay($game['id'], 6);
        $version = $this->state($game, $player)['version'];
        $answer = $this->act($game, $player, ['type' => 'move', 'version' => $version, 'pawn' => 0]);
        $this->check->same(200, $answer['status'], "arrivée du joueur $player");
    }

    /**
     * Quitte la partie.
     *
     * @param array<mixed>|string|null $body
     * @return array{status: int, json: array<string, mixed>, headers: string}
     */
    public function leave(array $game, int $player, array|string|null $body = null): array
    {
        return $this->api->call('POST', "/games/{$game['id']}/leave", $game['tokens'][$player], $body);
    }

    /**
     * Relance la partie. La nouvelle partie sera supprimée à la fin, elle aussi.
     *
     * @param array<mixed>|string|null $body
     * @return array{status: int, json: array<string, mixed>, headers: string}
     */
    public function rematch(array $game, int $player, array|string|null $body = null): array
    {
        $path = "/games/{$game['id']}/rematch";

        return $this->track($this->api->call('POST', $path, $game['tokens'][$player], $body));
    }

    /**
     * Retient la partie d'une réponse, pour la supprimer à la fin.
     *
     * @param array{status: int, json: array<string, mixed>, headers: string} $answer
     * @return array{status: int, json: array<string, mixed>, headers: string} la même réponse
     */
    public function track(array $answer): array
    {
        if (isset($answer['json']['game'])) {
            $this->gameIds[] = $answer['json']['game']['id'];
        }

        return $answer;
    }

    /** Cette partie existe-t-elle encore dans la base ? */
    public function exists(int $gameId): bool
    {
        return $this->db->fetchOne('SELECT id FROM games WHERE id = ?', [$gameId]) !== null;
    }

    /**
     * Demande le lancement, par défaut au nom de l'hôte (joueur 0).
     *
     * @param array<mixed>|string|null $body
     * @return array{status: int, json: array<string, mixed>, headers: string}
     */
    public function start(array $game, int $player = 0, array|string|null $body = null): array
    {
        return $this->api->call('POST', "/games/{$game['id']}/start", $game['tokens'][$player], $body);
    }

    /**
     * État complet vu par un joueur (0 à 3, dans l'ordre des places).
     *
     * @return array<string, mixed> champ « game » du contrat
     */
    public function state(array $game, int $player = 0): array
    {
        $answer = $this->api->call('GET', "/games/{$game['id']}/state", $game['tokens'][$player]);
        $this->check->same(200, $answer['status'], "lecture de l'état");

        return $answer['json']['game'];
    }

    /**
     * @param array<mixed>|string|null $body
     * @return array{status: int, json: array<string, mixed>, headers: string}
     */
    public function act(array $game, int $player, array|string|null $body): array
    {
        return $this->api->call('POST', "/games/{$game['id']}/actions", $game['tokens'][$player], $body);
    }

    /**
     * Vérifie une réponse d'erreur : statut, code, message et détails.
     *
     * @param array{status: int, json: array<string, mixed>} $answer
     * @param array<string, mixed>|null $details
     */
    public function expectError(int $status, string $code, array $answer, ?array $details = null): void
    {
        $this->check->same([$status, $code], [$answer['status'], $answer['json']['error']['code'] ?? null], 'erreur');
        $this->check->same(['error'], array_keys($answer['json']), 'forme de la réponse');
        $this->check->same(['code', 'message', 'details'], array_keys($answer['json']['error']), "forme de l'erreur");
        $this->check->true($answer['json']['error']['message'] !== '', 'message présent');

        if ($details !== null) {
            $this->check->same($details, $answer['json']['error']['details'], 'détails');
        }
    }

    /**
     * Met plusieurs demandes en concurrence sur la même partie. La ligne de la
     * partie est verrouillée pendant l'envoi : toutes les demandes lisent le même
     * état, se bloquent au moment d'écrire, puis sont libérées ensemble.
     *
     * @param list<array{0: string, 1: string, 2?: ?string, 3?: array<mixed>|string|null}> $requests
     * @return list<array{status: int, json: array<string, mixed>, headers: string}>
     */
    public function race(array $game, array $requests): array
    {
        return $this->api->callWhileHeld($requests, function (\Closure $send) use ($game): void {
            $this->db->transaction(function () use ($send, $game): void {
                $this->db->run('SELECT id FROM games WHERE id = ? FOR UPDATE', [$game['id']]);
                $send();
            });
        });
    }

    /**
     * @param list<int|null> $progress positions des 4 personnages
     */
    public function setPawns(int $playerId, array $progress): void
    {
        foreach ($progress as $pawn => $value) {
            $this->db->run('UPDATE pawns SET progress = ? WHERE player_id = ? AND pawn = ?', [$value, $playerId, $pawn]);
        }
    }

    /**
     * @param list<string> $cards main de ce joueur (noms de cartes)
     */
    public function setHand(int $playerId, array $cards): void
    {
        $this->db->run('UPDATE players SET hand = ?::jsonb WHERE id = ?', [json_encode($cards), $playerId]);
    }

    /**
     * Comme si le joueur actif venait de lancer cette face : il doit choisir un
     * personnage. Un 6 compte comme un vrai 6 (pas celui d'un Dé pipé) : relance.
     */
    public function setFaceToPlay(int $gameId, int $face): void
    {
        $this->db->run(
            "UPDATE games SET turn_step = 'move', turn_face = ?, turn_sixes = ?, turn_rolled = true WHERE id = ?",
            [$face, $face === 6 ? 1 : 0, $gameId],
        );
    }

    /** Comme si le joueur actif avait déjà lancé le dé, ou utilisé son pouvoir, pendant ce tour. */
    public function setTurnFlags(int $gameId, bool $rolled, bool $powerUsed = false): void
    {
        $this->db->run(
            'UPDATE games SET turn_rolled = ?, turn_power_used = ? WHERE id = ?',
            [$rolled, $powerUsed, $gameId],
        );
    }

    /** Change la fin du tour en cours : dans $delayMs millisecondes (négatif = déjà passée). */
    public function setDeadline(int $gameId, int $delayMs): void
    {
        $deadline = (int) (microtime(true) * 1000) + $delayMs;
        $this->db->run('UPDATE games SET turn_deadline_ms = ? WHERE id = ?', [$deadline, $gameId]);
    }

    /**
     * Met la partie à ce tour complet (6 : première nuit), ouvert par le joueur actif.
     */
    public function setClock(int $gameId, int $round): void
    {
        $phase = ($round - 1) % 7 < 5 ? 'day' : 'night';
        $this->db->run(
            'UPDATE games SET clock_round = ?, clock_phase = ?, clock_first_seat = turn_seat WHERE id = ?',
            [$round, $phase, $gameId],
        );
    }

    public function countEvents(int $gameId, string $type): int
    {
        return $this->db->fetchOne(
            'SELECT count(*) AS total FROM actions WHERE game_id = ? AND type = ?',
            [$gameId, $type],
        )['total'];
    }

    /** Supprime les parties d'essai ; joueurs, personnages et historique suivent (CASCADE). */
    public function cleanUp(): void
    {
        foreach ($this->gameIds as $gameId) {
            $this->db->run('DELETE FROM games WHERE id = ?', [$gameId]);
        }
    }
}
