# framework-php

Framework PHP 8.3 maison, sans bibliothèque externe. Il sert à n'importe quelle API JSON :
aucun mot propre à une application précise n'y entre.

Espace de noms : `App\Lib\` (chargé en PSR-4 depuis `framework-php/src/`).

## Noyau HTTP

| Classe | Rôle |
|---|---|
| `Http\Request` | La requête reçue : adresse (sans la chaîne de requête), méthode, en-têtes, corps, paramètres |
| `Http\Response` | La réponse : `statusCode` et `content`, remplis par le contrôleur |
| `Controllers\AbstractController` | Le contrat de tout contrôleur : `process(Request): Response` |
| `Http\HttpException` | Une erreur prévue, à renvoyer au client (statut, code stable, message, détails) |
| `Http\ErrorResponder` | Transforme n'importe quelle exception en réponse JSON |

### Écrire un contrôleur

```php
use App\Lib\Controllers\AbstractController;
use App\Lib\Http\HttpException;
use App\Lib\Http\Request;
use App\Lib\Http\Response;

final class CreateItemController extends AbstractController
{
    public function process(Request $request): Response
    {
        $data = $request->getJsonBody();
        if ($data === null || !isset($data['name'])) {
            throw new HttpException(422, 'INVALID_FIELD', 'Le nom est obligatoire.', ['field' => 'name']);
        }

        $response = new Response();
        $response->statusCode = 201;
        $response->content = json_encode(['name' => $data['name']], JSON_THROW_ON_ERROR);

        return $response;
    }
}
```

### Renvoyer les erreurs en JSON

Le point d'entrée attrape toutes les exceptions et laisse `ErrorResponder` répondre :

```php
try {
    $response = (new CreateItemController())->process(new Request());
} catch (\Throwable $exception) {
    $response = (new ErrorResponder())->toResponse($exception);
}

http_response_code($response->statusCode);
header('Content-Type: application/json; charset=utf-8');
echo $response->content;
```

Toutes les erreurs ont la même forme :

```json
{ "error": { "code": "INVALID_FIELD", "message": "Le nom est obligatoire.", "details": { "field": "name" } } }
```

Une exception qui n'est pas une `HttpException` donne un `500 INTERNAL_ERROR` : son message
part dans le journal du serveur et n'est jamais envoyé au client.

## Tests

```bash
php framework-php/tests/run.php
```

Chaque fichier `tests/*Test.php` renvoie un tableau « nom du test => fonction » ; un test échoue
s'il lance une exception. Aucune bibliothèque de test n'est nécessaire.
