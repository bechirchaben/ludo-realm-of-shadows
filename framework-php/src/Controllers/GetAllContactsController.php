<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * GET /contact : la liste des messages.
 * GET /contact?id=... : un seul message (404 s'il n'existe pas, 422 si l'id est invalide,
 * même s'il n'est pas un texte : ?id[]=x).
 */
class GetAllContactsController extends AbstractController
{
    public function process(Request $request): Response
    {
        $store = new ContactStore();
        $result = ContactInput::hasId()
            ? $store->read(ContactInput::id($request))
            : $store->all();

        $response = new Response();
        $response->statusCode = 200;
        $response->content = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return $response;
    }
}
