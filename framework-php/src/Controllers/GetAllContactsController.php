<?php

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class GetAllContactsController extends AbstractController
{
    private const string CONTACTS_DIR = __DIR__ . '/../../var/contacts';

    public function process(Request $request): Response
    {
        $response = new Response();
        $fileName = $request->getQueryParam('file');

        if ($fileName !== null) {
            $fileName = basename($fileName);
            $path = self::CONTACTS_DIR . '/' . $fileName;

            if (str_ends_with($fileName, '.json') === false || is_file($path) === false) {
                $response->statusCode = 404;
                $response->content = json_encode(['error' => 'Contact introuvable']);
                return $response;
            }

            $response->statusCode = 200;
            $response->content = json_encode(json_decode(file_get_contents($path), true));
            return $response;
        }

        $contacts = [];

        if (is_dir(self::CONTACTS_DIR) === true) {

            $files = glob(self::CONTACTS_DIR . '/*.json');

            foreach ($files as $file) {
                $contact = json_decode(file_get_contents($file), true);

                if (is_array($contact) === true) {
                    $contacts[] = $contact;
                }
            }
        }

        $response->statusCode = 200;
        $response->content = json_encode($contacts);
        return $response;
    }
}