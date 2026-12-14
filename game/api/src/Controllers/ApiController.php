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
     * Note une demande refusée dans le journal du serveur, sans le jeton ni le
     * corps reçu.
     *
     * @param string $what début du message, par exemple « Action refusée »
     */
    protected function logRefusal(string $what, HttpException $exception, ?PlayerIdentity $player): void
    {
        error_log(sprintf(
            '%s : %s (partie %s, joueur %s)',
            $what,
            $exception->errorCode,
            $player?->gameId ?? 'inconnue',
            $player?->playerId ?? 'inconnu',
        ));
    }
}
