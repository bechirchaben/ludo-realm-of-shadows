<?php

namespace App\Lib\Http;

class Request
{
    private readonly string $uri;
    private readonly string $method;
    private readonly array $headers;
    private readonly string $body;
    private readonly array $query;
    private array $routeParams = [];

    public function __construct()
    {
        $this->uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
        $this->method = $_SERVER['REQUEST_METHOD'];
        $this->headers = getallheaders();
        $this->body = file_get_contents('php://input');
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

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): string
    {
        return $this->body;
    }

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
