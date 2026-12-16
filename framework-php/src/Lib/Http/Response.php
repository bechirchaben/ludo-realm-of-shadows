<?php

declare(strict_types=1);

namespace App\Lib\Http;

/**
 * La réponse à renvoyer : un statut HTTP et un contenu (du JSON en général).
 * Les propriétés sont publiques : le contrôleur les remplit directement.
 */
class Response
{
    public int $statusCode = 200;
    public string $content = '';
}
