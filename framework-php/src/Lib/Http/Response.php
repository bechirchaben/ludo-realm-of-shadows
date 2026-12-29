<?php

declare(strict_types=1);

namespace App\Lib\Http;

/**
 * La réponse à renvoyer : un code HTTP et un contenu (texte JSON en général).
 * Le point d'entrée l'envoie au navigateur.
 */
class Response
{
    // Publiques : les contrôleurs remplissent directement ces deux valeurs.
    public int $statusCode = 200;
    public string $content = '';
}
