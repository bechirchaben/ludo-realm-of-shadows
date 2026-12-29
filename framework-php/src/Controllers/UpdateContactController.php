<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * PATCH /contact?id=... : modifie un ou plusieurs champs d'un message.
 * Réponse 200 : le message modifié.
 */
class UpdateContactController extends AbstractController
{
    public function process(Request $request): Response
    {
        $id = ContactInput::id($request);
        $store = new ContactStore();
        $contact = $store->read($id);
        $data = ContactInput::fields($request, false);

        $contact = array_merge($contact, $data);
        $contact['dateOfLastUpdate'] = time();
        $store->write($id, $contact);

        $response = new Response();
        $response->statusCode = 200;
        $response->content = json_encode($contact, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        return $response;
    }
}
