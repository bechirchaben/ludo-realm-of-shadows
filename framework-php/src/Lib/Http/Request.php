<?php

declare(strict_types=1);

namespace App\Lib\Http;

/**
 * La requête HTTP reçue : adresse, méthode, en-têtes, corps et paramètres de
 * l'adresse. Elle est lue une seule fois, à la création, puis ne change plus :
 * le routeur ajoute les paramètres de la route sur une copie (withRouteParams).
 *
 * Rien n'est vérifié ici : c'est au contrôleur de valider ce qu'il reçoit.
 */
class Request
{
    private readonly string $uri;
    private readonly string $method;
    /** @var array<string, string> */
    private readonly array $headers;
    private readonly string $body;
    /** @var array<mixed> */
    private readonly array $query;
    /** @var array<string, string> */
    private array $routeParams = [];

    public function __construct()
    {
        // Hors d'un serveur web (ligne de commande), ces valeurs peuvent manquer :
        // on prend alors la racine et GET, sans erreur.
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = is_string($uri) ? parse_url($uri, PHP_URL_PATH) : null;
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        // false si le corps ne peut pas être lu : on garde alors un corps vide.
        $body = file_get_contents('php://input');

        $this->uri = is_string($path) && $path !== '' ? $path : '/';
        $this->method = is_string($method) ? $method : 'GET';
        $this->headers = self::readHeaders();
        $this->body = $body === false ? '' : $body;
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
     * @return array<string, string> nom de l'en-tête => valeur (la casse des noms
     *         dépend du serveur : comparer avec array_change_key_case)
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
     * Le corps lu comme du JSON : un tableau (objet ou liste), ou null si le corps
     * est vide, mal écrit, ou contient autre chose (un nombre, un texte).
     *
     * @return array<mixed>|null
     */
    public function getJsonBody(): ?array
    {
        $data = json_decode($this->body, true);

        return is_array($data) ? $data : null;
    }

    /**
     * Paramètre de l'adresse (?nom=valeur), ou null s'il est absent ou n'est pas un
     * simple texte (?nom[]=1 donne un tableau, refusé ici).
     */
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

    /**
     * Les en-têtes reçus. getallheaders() existe avec Apache, PHP-FPM et le serveur
     * intégré de PHP ; sinon, on les retrouve dans $_SERVER (HTTP_CONTENT_TYPE,
     * par exemple, et CONTENT_TYPE / CONTENT_LENGTH, rangés à part).
     *
     * @return array<string, string>
     */
    private static function readHeaders(): array
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }

        $headers = [];

        foreach ($_SERVER as $key => $value) {
            $key = (string) $key;

            if (str_starts_with($key, 'HTTP_')) {
                $key = substr($key, strlen('HTTP_'));
            } elseif (!in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                continue;
            }

            if (is_string($value)) {
                // CONTENT_TYPE devient Content-Type.
                $name = str_replace('_', '-', ucwords(strtolower($key), '_'));
                $headers[$name] = $value;
            }
        }

        return $headers;
    }
}
