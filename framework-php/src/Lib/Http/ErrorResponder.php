<?php

declare(strict_types=1);

namespace App\Lib\Http;

/**
 * Transforme une exception en réponse JSON, toujours de la même forme :
 * { "error": { "code": "...", "message": "...", "details": {} } }
 */
class ErrorResponder
{
    public function toResponse(\Throwable $exception): Response
    {
        if ($exception instanceof HttpException) {
            return $this->build(
                $exception->statusCode,
                $exception->errorCode,
                $exception->getMessage(),
                $exception->details,
            );
        }

        // Erreur imprévue : le détail va dans le journal du serveur, jamais au
        // client. La pile d'appels n'est pas écrite, car elle peut contenir des
        // données reçues.
        error_log(sprintf(
            'Erreur interne : %s « %s » (%s:%d)',
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
        ));

        return $this->build(500, 'INTERNAL_ERROR', 'Une erreur interne est survenue.', []);
    }

    /**
     * @param array<string, mixed> $details
     */
    private function build(int $statusCode, string $code, string $message, array $details): Response
    {
        $error = [
            'code' => $code,
            'message' => $message,
            // (object) : une liste vide de détails doit donner {} et non [].
            'details' => (object) $details,
        ];

        $response = new Response();
        $response->statusCode = $statusCode;
        $response->content = json_encode(
            ['error' => $error],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );

        return $response;
    }
}
