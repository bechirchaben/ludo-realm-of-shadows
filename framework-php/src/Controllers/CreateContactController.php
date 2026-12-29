<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Events\ContactCreated;
use App\Lib\Controllers\AbstractController;
use App\Lib\Event\EventDispatcher;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * POST /contact : enregistre un message (email, subject, message).
 * Réponse 201 : { "id": "..." }, l'identifiant à donner ensuite dans ?id=.
 * Lance l'événement ContactCreated une fois le message enregistré.
 */
class CreateContactController extends AbstractController
{
    // Donnés par le conteneur, qui lit ce constructeur.
    public function __construct(
        private readonly ContactStore $store,
        private readonly EventDispatcher $events,
    ) {
    }

    public function process(Request $request): Response
    {
        $data = ContactInput::fields($request, true);
        $id = ContactStore::newId();
        $now = time();

        $this->store->write($id, [
            'id' => $id,
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'dateOfCreation' => $now,
            'dateOfLastUpdate' => $now,
        ]);
        $this->events->dispatch(new ContactCreated($id));

        $response = new Response();
        $response->statusCode = 201;
        $response->content = json_encode(['id' => $id], JSON_THROW_ON_ERROR);
        return $response;
    }
}
