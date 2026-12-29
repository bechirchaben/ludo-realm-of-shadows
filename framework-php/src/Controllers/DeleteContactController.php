<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

/**
 * DELETE /contact?id=... : supprime un message. Réponse 204, sans corps.
 */
class DeleteContactController extends AbstractController
{
    // Donné par le conteneur, qui lit ce constructeur.
    public function __construct(private readonly ContactStore $store)
    {
    }

    public function process(Request $request): Response
    {
        $this->store->delete(ContactInput::id($request));

        $response = new Response();
        $response->statusCode = 204;
        return $response;
    }
}
