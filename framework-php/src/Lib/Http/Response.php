<?php

// app/src/Lib/Http/Response.php

namespace App\Lib\Http;

class Response
{
    // public : les controllers modifient directement ces valeurs (chapitre 08)
    public int $statusCode = 200;
    public string $content = '';
}
