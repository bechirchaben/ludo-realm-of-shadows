<?php

declare(strict_types=1);

namespace Ludo\Http;

use App\Lib\Http\Request;
use Ludo\Game\PlayerIdentity;
use Ludo\Game\PlayerRepository;

/**
 * Reconnaît le joueur grâce au jeton de l'en-tête « Authorization ».
 */
final class PlayerAuth
{
    private const string BEARER_PATTERN = '/^Bearer +([0-9a-f]{64})$/Di';

    /** 18 chiffres au plus : le nombre tient toujours dans un entier PHP. */
    private const string ID_PATTERN = '/^[1-9][0-9]{0,17}$/D';

    public function __construct(private readonly PlayerRepository $players)
    {
    }

    /**
     * Joueur qui fait la demande, s'il appartient à la partie de l'adresse.
     */
    public function requireMember(Request $request): PlayerIdentity
    {
        $headers = array_change_key_case($request->getHeaders(), CASE_LOWER);

        if (preg_match(self::BEARER_PATTERN, $headers['authorization'] ?? '', $matches) !== 1) {
            throw ApiError::unauthenticated();
        }

        $player = $this->players->findByToken(strtolower($matches[1])) ?? throw ApiError::unauthenticated();
        $gameId = $request->getRouteParam('id') ?? '';

        // Même réponse si la partie n'existe pas ou si le joueur n'en fait pas
        // partie : on ne révèle pas l'existence des parties des autres.
        if (preg_match(self::ID_PATTERN, $gameId) !== 1 || (int) $gameId !== $player->gameId) {
            throw ApiError::gameNotFound();
        }

        return $player;
    }
}
