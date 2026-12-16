<?php

declare(strict_types=1);

namespace App\Lib\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * Le contrat de tous les contrôleurs : ils reçoivent une Request et renvoient une Response.
 */
abstract class AbstractController
{
    abstract public function process(Request $request): Response;
}
