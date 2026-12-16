<?php

declare(strict_types=1);

use App\Lib\Http\ErrorResponder;
use App\Lib\Http\HttpException;
use App\Lib\Http\Request;

/**
 * Prépare une requête comme si elle venait du serveur web.
 *
 * @param array<string, mixed> $query
 */
function makeRequest(string $method, string $uri, array $query = []): Request
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $uri;
    $_GET = $query;

    return new Request();
}

/**
 * @return array<string, mixed>
 */
function decodeError(string $json): array
{
    return json_decode($json, true, 512, JSON_THROW_ON_ERROR)['error'];
}

return [
    'Request : l\'adresse ne garde que le chemin, sans la chaîne de requête' => function (): void {
        $request = makeRequest('POST', '/api/items/12?sort=asc');

        check($request->getUri() === '/api/items/12', 'chemin attendu : /api/items/12');
        check($request->getMethod() === 'POST', 'méthode attendue : POST');
    },

    'Request : un paramètre de requête qui n\'est pas une chaîne donne null' => function (): void {
        $request = makeRequest('GET', '/items', ['sort' => 'asc', 'ids' => ['1', '2']]);

        check($request->getQueryParam('sort') === 'asc', 'sort attendu : asc');
        check($request->getQueryParam('ids') === null, 'un tableau doit donner null');
        check($request->getQueryParam('absent') === null, 'un paramètre absent doit donner null');
    },

    'Request : un corps vide n\'est pas du JSON' => function (): void {
        check(makeRequest('POST', '/items')->getJsonBody() === null, 'corps vide : null attendu');
    },

    'Request : withRouteParams renvoie une copie et laisse l\'original intact' => function (): void {
        $original = makeRequest('GET', '/items/12');
        $copy = $original->withRouteParams(['id' => '12']);

        check($copy->getRouteParam('id') === '12', 'la copie doit avoir id = 12');
        check($original->getRouteParam('id') === null, 'l\'original ne doit pas changer');
    },

    'ErrorResponder : une HttpException donne son statut, son code et ses détails' => function (): void {
        $exception = new HttpException(422, 'INVALID_FIELD', 'Champ invalide.', ['field' => 'name']);
        $response = (new ErrorResponder())->toResponse($exception);
        $error = decodeError($response->content);

        check($response->statusCode === 422, 'statut attendu : 422');
        check($error['code'] === 'INVALID_FIELD', 'code attendu : INVALID_FIELD');
        check($error['message'] === 'Champ invalide.', 'message attendu');
        check($error['details'] === ['field' => 'name'], 'détails attendus');
    },

    'ErrorResponder : sans détails, « details » vaut {} et non []' => function (): void {
        $response = (new ErrorResponder())->toResponse(new HttpException(404, 'NOT_FOUND', 'Introuvable.'));

        check(str_contains($response->content, '"details":{}'), 'details doit être un objet JSON vide');
    },

    'ErrorResponder : une erreur imprévue donne 500 sans révéler son message' => function (): void {
        // Le message part dans le journal du serveur : on le dirige vers un fichier temporaire.
        $log = tempnam(sys_get_temp_dir(), 'log');
        $previousLog = ini_set('error_log', $log);

        $response = (new ErrorResponder())->toResponse(new \RuntimeException('mot de passe : secret'));

        ini_set('error_log', (string) $previousLog);
        $logged = (string) file_get_contents($log);
        unlink($log);

        check($response->statusCode === 500, 'statut attendu : 500');
        check(decodeError($response->content)['code'] === 'INTERNAL_ERROR', 'code attendu : INTERNAL_ERROR');
        check(str_contains($response->content, 'secret') === false, 'le message ne doit pas être envoyé au client');
        check(str_contains($logged, 'secret'), 'le message doit être écrit dans le journal');
    },
];
