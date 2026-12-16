<?php

declare(strict_types=1);

namespace App\Lib\Http;

/**
 * La requête HTTP reçue : adresse, méthode, en-têtes, corps et paramètres.
 */
class Request
{
    private readonly string $uri;
    private readonly string $method;
    /** @var array<string, string> */
    private readonly array $headers;
    private readonly string $body;
    /** @var array<string, mixed> */
    private readonly array $query;
    /** @var array<string, string> */
    private array $routeParams = [];

    public function __construct()
    {
        $this->uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        // getallheaders() n'existe pas en ligne de commande (tests, scripts).
        $this->headers = function_exists('getallheaders') ? getallheaders() : [];
        // (string) : en cas d'échec de lecture, file_get_contents renvoie false.
        $this->body = (string) file_get_contents('php://input');
        $this->query = $_GET;
    }

    public function getUri(): string
    {
        return $this->uri;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * Le corps lu comme du JSON ; null s'il est vide, invalide ou n'est pas un objet ou un tableau.
     *
     * @return array<mixed>|null
     */
    public function getJsonBody(): ?array
    {
        $data = json_decode($this->body, true);
        return is_array($data) ? $data : null;
    }

    public function getQueryParam(string $name): ?string
    {
        $value = $this->query[$name] ?? null;
        return is_string($value) ? $value : null;
    }

    /**
     * Paramètre lu dans l'adresse : pour la route /items/{id}, getRouteParam('id').
     */
    public function getRouteParam(string $name): ?string
    {
        return $this->routeParams[$name] ?? null;
    }

    /**
     * Copie de la requête avec les paramètres trouvés par le routeur.
     *
     * @param array<string, string> $params
     */
    public function withRouteParams(array $params): self
    {
        $copy = clone $this;
        $copy->routeParams = $params;
        return $copy;
    }
}
