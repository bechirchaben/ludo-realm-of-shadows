<?php

declare(strict_types=1);

namespace Ludo\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\HttpException;
use App\Lib\Http\Response;
use Ludo\Game\PlayerIdentity;

/**
 * Base des contrôleurs du jeu : répondre, et noter les demandes refusées.
 */
abstract class ApiController extends AbstractController
{
    /**
     * @param array<string, mixed> $data
     */
    protected function json(int $statusCode, array $data): Response
    {
        $response = new Response();
        $response->statusCode = $statusCode;
        $response->content = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $response;
    }

    /**
     * 204 : réussi, sans contenu.
     */
    protected function noContent(): Response
    {
        $response = new Response();
        $response->statusCode = 204;

        return $response;
    }

    /**
     * Fait le travail demandé par ce joueur. S'il est refusé, le refus est noté
     * dans le journal du serveur (sans le jeton ni le corps reçu), puis la même
     * erreur est renvoyée au navigateur.
     *
     * Règle commune : l'authentification (PlayerAuth::requireMember) se fait
     * avant, hors de ce journal. Seules les demandes d'un joueur reconnu y sont
     * notées.
     *
     * @template T
     * @param string $what début du message, par exemple « Action refusée »
     * @param \Closure(): T $work
     * @return T
     */
    protected function logRefusals(string $what, PlayerIdentity $player, \Closure $work): mixed
    {
        try {
            return $work();
        } catch (HttpException $exception) {
            error_log(sprintf(
                '%s : %s (partie %s, joueur %s)',
                $what,
                $exception->errorCode,
                $player->gameId,
                $player->playerId,
            ));

            throw $exception;
        }
    }
}
