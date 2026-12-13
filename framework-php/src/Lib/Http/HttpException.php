<?php

declare(strict_types=1);

namespace App\Lib\Http;

/**
 * Erreur prévue, à renvoyer au client : un statut HTTP, un code stable (lu par
 * le programme client), un message lisible et des détails facultatifs.
 *
 * Elle peut être lancée n'importe où : ErrorResponder la transforme en réponse.
 */
class HttpException extends \RuntimeException
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
