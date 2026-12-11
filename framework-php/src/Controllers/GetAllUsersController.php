<?php

// app/src/Controllers/GetAllUsersController.php

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class GetAllUsersController extends AbstractController
{
    public function process(Request $request): Response
    {
        $response = new Response();
        $response->statusCode = 200;
        $response->content = 'liste des utilisateurs';
        return $response;
    }
}
