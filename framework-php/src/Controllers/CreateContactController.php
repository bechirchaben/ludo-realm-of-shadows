<?php

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class CreateContactController extends AbstractController
{
    private const array ALLOWED_FIELDS = ['email', 'subject', 'message'];
    private const string CONTACTS_DIR = __DIR__ . '/../../var/contacts';

    public function process(Request $request): Response
    {
        $response = new Response();

        $headers = array_change_key_case($request->getHeaders(), CASE_LOWER);
        $contentType = $headers['content-type'] ?? '';

        if (str_starts_with($contentType, 'application/json') === false) {
            $response->statusCode = 400;
            $response->content = 'Content-Type doit être application/json';
            return $response;
        }

        $data = $request->getJsonBody();

        if ($data === null) {
            $response->statusCode = 400;
            $response->content = 'Invalide JSON body';
            return $response;
        }
    
        $receivedKeys = array_keys($data);
        $extraKeys = array_diff($receivedKeys, self::ALLOWED_FIELDS);
        $missingKeys = array_diff(self::ALLOWED_FIELDS, $receivedKeys);

        if (count($extraKeys) > 0 || count($missingKeys) > 0) {
            $response->statusCode = 400;
            $response->content = "Seuls l'adresse e-mail, l'objet et le message sont autorisés et requis.";
            return $response;
        }

        foreach (self::ALLOWED_FIELDS as $field) {
            if (is_string($data[$field]) === false || trim($data[$field]) === '') {
                $response->statusCode = 400;
                $response->content = 'Field ' . $field . ' Doit être une chaîne non vide';
                return $response;
            }
        }

        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $response->statusCode = 400;
            $response->content = 'Invalide email';
            return $response;
        }

        if (is_dir(self::CONTACTS_DIR) === false) {
            mkdir(self::CONTACTS_DIR, 0777, true);
        }

        $now = time();
        $fileName = $now . '_' . $data['email'] . '.json';

        $contact = [
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'dateOfCreation' => $now,
            'dateOfLastUpdate' => $now,
        ];

        file_put_contents(self::CONTACTS_DIR . '/' . $fileName, json_encode($contact, JSON_PRETTY_PRINT));

        $response->statusCode = 201;
        $response->content = json_encode(['file' => $fileName]);
        return $response;
        return $response;
    }
}