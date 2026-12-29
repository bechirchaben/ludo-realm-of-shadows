<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * POST /contact : enregistre un message (email, subject, message).
 * Réponse 201 : { "id": "..." }, l'identifiant à donner ensuite dans ?id=.
 */
class CreateContactController extends AbstractController
{
    public function process(Request $request): Response
    {
        $data = ContactInput::fields($request, true);
        $id = ContactStore::newId();
        $now = time();

        (new ContactStore())->write($id, [
            'id' => $id,
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'dateOfCreation' => $now,
            'dateOfLastUpdate' => $now,
        ]);

        $response = new Response();
        $response->statusCode = 201;
        $response->content = json_encode(['id' => $id], JSON_THROW_ON_ERROR);
        return $response;
    }
}
