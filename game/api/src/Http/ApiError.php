<?php

declare(strict_types=1);

namespace Ludo\Http;

use App\Lib\Http\HttpException;
use Ludo\Rules\GameRules;
use Ludo\Rules\RuleException;

/**
 * Toutes les erreurs du contrat (docs/api.md), au même endroit.
 */
final class ApiError
{
    public static function unauthenticated(): HttpException
    {
        return new HttpException(401, 'UNAUTHENTICATED', 'Jeton absent ou inconnu.');
    }

    public static function gameNotFound(): HttpException
    {
        return new HttpException(404, 'GAME_NOT_FOUND', 'Partie introuvable.');
    }

    public static function gameFull(): HttpException
    {
        return new HttpException(409, 'GAME_FULL', 'Cette partie est complète ou déjà commencée.');
    }

    public static function notHost(): HttpException
    {
        return new HttpException(403, 'NOT_HOST', "Seul l'hôte peut lancer la partie.");
    }

    public static function gameAlreadyStarted(): HttpException
    {
        return new HttpException(409, 'GAME_ALREADY_STARTED', 'Cette partie a déjà été lancée.');
    }

    public static function notEnoughPlayers(): HttpException
    {
        $message = sprintf('Il faut au moins %d joueurs pour lancer la partie.', GameRules::MIN_PLAYERS);

        return new HttpException(409, 'NOT_ENOUGH_PLAYERS', $message);
    }

    public static function gameNotFinished(): HttpException
    {
        return new HttpException(409, 'GAME_NOT_FINISHED', "Cette partie n'est pas finie.");
    }

    public static function nameTaken(): HttpException
    {
        return new HttpException(409, 'NAME_TAKEN', 'Ce nom est déjà pris dans cette partie.');
    }

    /**
     * @param list<string> $fields champs en cause
     */
    public static function invalidRequest(array $fields): HttpException
    {
        return new HttpException(422, 'INVALID_REQUEST', 'La demande est invalide.', ['fields' => $fields]);
    }

    /**
     * @param list<string> $fields champs en cause
     */
    public static function invalidAction(array $fields): HttpException
    {
        return new HttpException(422, 'INVALID_ACTION', "L'action est invalide.", ['fields' => $fields]);
    }

    public static function staleVersion(int $currentVersion): HttpException
    {
        return new HttpException(
            409,
            'STALE_VERSION',
            'La partie a changé entre-temps.',
            ['currentVersion' => $currentVersion],
        );
    }

    /**
     * Donne son statut HTTP à une erreur de règle.
     */
    public static function fromRule(RuleException $exception): HttpException
    {
        $statusCode = match ($exception->ruleCode) {
            RuleException::GAME_NOT_PLAYING => 409,
            RuleException::NOT_YOUR_TURN => 403,
            default => 422,
        };

        return new HttpException($statusCode, $exception->ruleCode, $exception->getMessage(), [], $exception);
    }
}
