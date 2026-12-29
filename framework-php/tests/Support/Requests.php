<?php

declare(strict_types=1);

namespace FrameworkTests\Support;

use App\Lib\Http\Request;

/**
 * Fabrique une Request sans serveur web : Request lit $_SERVER, on le remplit
 * donc avant. En ligne de commande, getallheaders() n'existe pas : les en-têtes
 * sont relus dans les clés HTTP_* de $_SERVER.
 */
final class Requests
{
    /**
     * @param array<string, string> $headers nom => valeur (« Authorization » => « Bearer x »)
     */
    public static function make(string $method, string $uri, array $headers = []): Request
    {
        foreach (array_keys($_SERVER) as $key) {
            if (str_starts_with((string) $key, 'HTTP_')) {
                unset($_SERVER[$key]);
            }
        }

        $_SERVER['REQUEST_METHOD'] = $method;
        $_SERVER['REQUEST_URI'] = $uri;

        foreach ($headers as $name => $value) {
            $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }

        return new Request();
    }
}
