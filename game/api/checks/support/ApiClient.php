<?php

declare(strict_types=1);

namespace Ludo\Checks;

/**
 * Appelle l'API comme le ferait un navigateur.
 */
final class ApiClient
{
    /** Temps laissé aux demandes pour arriver au point de blocage. */
    private const float HOLD_SECONDS = 1.0;

    public function __construct(private readonly string $baseUrl)
    {
    }

    /**
     * @param array<mixed>|string|null $body tableau converti en JSON, ou texte envoyé tel quel
     * @return array{status: int, json: array<string, mixed>, headers: string}
     */
    public function call(string $method, string $path, ?string $token = null, array|string|null $body = null): array
    {
        return $this->callTogether([[$method, $path, $token, $body]])[0];
    }

    /**
     * Envoie plusieurs demandes en même temps, pour vérifier la concurrence.
     *
     * @param list<array{0: string, 1: string, 2?: ?string, 3?: array<mixed>|string|null}> $requests
     * @return list<array{status: int, json: array<string, mixed>, headers: string}>
     */
    public function callTogether(array $requests): array
    {
        $pending = $this->start($requests);
        $this->wait($pending);

        return array_map($this->read(...), $pending['handles']);
    }

    /**
     * Comme callTogether(), mais $hold garde les demandes bloquées côté serveur
     * un moment : il reçoit une fonction qui les envoie et leur laisse le temps
     * d'arriver au point de blocage.
     *
     * @param list<array{0: string, 1: string, 2?: ?string, 3?: array<mixed>|string|null}> $requests
     * @param \Closure(\Closure): void $hold
     * @return list<array{status: int, json: array<string, mixed>, headers: string}>
     */
    public function callWhileHeld(array $requests, \Closure $hold): array
    {
        $pending = null;
        $hold(function () use (&$pending, $requests): void {
            $pending = $this->start($requests);
            $this->wait($pending, self::HOLD_SECONDS);
        });
        $this->wait($pending);

        return array_map($this->read(...), $pending['handles']);
    }

    /**
     * @return array{multi: \CurlMultiHandle, handles: list<\CurlHandle>}
     */
    private function start(array $requests): array
    {
        $multi = curl_multi_init();
        $handles = array_map(fn (array $request) => $this->prepare(...$request), $requests);

        foreach ($handles as $handle) {
            curl_multi_add_handle($multi, $handle);
        }

        return ['multi' => $multi, 'handles' => $handles];
    }

    /**
     * Attend la fin des demandes, ou au plus $seconds.
     */
    private function wait(array $pending, float $seconds = INF): void
    {
        $end = microtime(true) + $seconds;

        do {
            curl_multi_exec($pending['multi'], $running);
            curl_multi_select($pending['multi'], 0.05);
        } while ($running > 0 && microtime(true) < $end);
    }

    /**
     * @param array<mixed>|string|null $body
     */
    private function prepare(
        string $method,
        string $path,
        ?string $token = null,
        array|string|null $body = null,
    ): \CurlHandle {
        $headers = ['Content-Type: application/json'];

        if ($token !== null) {
            $headers[] = "Authorization: Bearer $token";
        }

        $handle = curl_init($this->baseUrl . $path);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 20,
        ]);

        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, is_array($body) ? json_encode($body) : $body);
        }

        return $handle;
    }

    /**
     * @return array{status: int, json: array<string, mixed>, headers: string}
     */
    private function read(\CurlHandle $handle): array
    {
        $raw = (string) curl_multi_getcontent($handle);
        $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
        $content = substr($raw, $headerSize);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        // 204 : la seule réponse qui n'a pas de corps.
        $json = $status === 204 && $content === '' ? [] : json_decode($content, true);

        if (!is_array($json)) {
            throw new \RuntimeException('Réponse qui n\'est pas du JSON : ' . curl_error($handle) . substr($content, 0, 200));
        }

        return [
            'status' => $status,
            'json' => $json,
            'headers' => substr($raw, 0, $headerSize),
        ];
    }
}
