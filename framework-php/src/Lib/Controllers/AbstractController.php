<?php

declare(strict_types=1);

namespace App\Lib\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;

abstract class AbstractController
{
    // Le contrat : tous les contrôleurs reçoivent une Request et renvoient une Response.
    abstract public function process(Request $request): Response;
}
