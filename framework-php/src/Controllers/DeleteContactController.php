<?php

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class DeleteContactController extends AbstractController
{
    private const string CONTACTS_DIR = __DIR__ . '/../../var/contacts';

    public function process(Request $request): Response
    {
        $response = new Response();

        $fileName = basename($request->getQueryParam('file') ?? '');
        $path = self::CONTACTS_DIR . '/' . $fileName;

        if (str_ends_with($fileName, '.json') === false || is_file($path) === false) {
            $response->statusCode = 404;
            $response->content = json_encode(['error' => 'Contact introuvable']);
            return $response;
        }

        unlink($path);

        $response->statusCode = 204;
        $response->content = '';
        return $response;
    }
}