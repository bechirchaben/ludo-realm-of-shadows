<?php

namespace App\Controllers;

use App\Lib\Controllers\AbstractController;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

class UpdateContactController extends AbstractController
{
    private const array ALLOWED_FIELDS = ['email', 'subject', 'message'];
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

        $headers = array_change_key_case($request->getHeaders(), CASE_LOWER);
        if (str_starts_with($headers['content-type'] ?? '', 'application/json') === false) {
            $response->statusCode = 400;
            $response->content = json_encode(['error' => 'Content-Type doit être application/json']);
            return $response;
        }

        $data = $request->getJsonBody();
        if ($data === null || count($data) === 0) {
            $response->statusCode = 400;
            $response->content = json_encode(['error' => 'Body JSON invalide ou vide']);
            return $response;
        }
        $extraKeys = array_diff(array_keys($data), self::ALLOWED_FIELDS);
        if (count($extraKeys) > 0) {
            $response->statusCode = 400;
            $response->content = json_encode(['error' => 'Seuls email, subject et message sont modifiables']);
            return $response;
        }

        foreach ($data as $field => $value) {
            if (is_string($value) === false || trim($value) === '') {
                $response->statusCode = 400;
                $response->content = json_encode(['error' => $field . ' doit être un texte non vide']);
                return $response;
            }
        }
        if (isset($data['email']) && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $response->statusCode = 400;
            $response->content = json_encode(['error' => 'Email invalide']);
            return $response;
        }
        $contact = json_decode(file_get_contents($path), true);
        $contact = array_merge($contact, $data);
        $contact['dateOfLastUpdate'] = time();

        file_put_contents($path, json_encode($contact, JSON_PRETTY_PRINT));

        $response->statusCode = 200;
        $response->content = json_encode($contact);
        return $response;
    }
}