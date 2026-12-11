<?php

// app/src/Lib/Controllers/AbstractController.php

namespace App\Lib\Controllers;

use App\Lib\Http\Request;
use App\Lib\Http\Response;

abstract class AbstractController
{
    // Le contrat : tous les controllers reçoivent une Request et renvoient une Response
    abstract public function process(Request $request): Response;
}
