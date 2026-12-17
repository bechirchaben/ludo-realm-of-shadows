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

## Routeur

`Http\Router` associe une adresse et une méthode HTTP à un contrôleur. Les routes sont écrites
en JSON, un fichier par module :

```json
[
    { "uri": "/api/items", "method": "POST", "controller": "CreateItemController" },
    { "uri": "/api/items/{id}", "method": "GET", "controller": "GetItemController" }
]
```

```php
$router = new Router(
    Router::loadRoutes(...glob(__DIR__ . '/routes/*.json')), // tous les fichiers, bout à bout
    'MyApp\\Controllers\\',                                   // espace de noms des contrôleurs
);
$response = $router->dispatch(new Request());
```

- `{id}` est un paramètre : dans le contrôleur, `$request->getRouteParam('id')`. Un segment vide
  (`/api/items/`) ne correspond pas.
- Adresse inconnue : `HttpException` 404 `NOT_FOUND`. Adresse connue mais autre méthode : 405
  `METHOD_NOT_ALLOWED`. Avec `ErrorResponder`, ces erreurs partent en JSON.
- Une route mal écrite (clé manquante) est refusée dès la construction du routeur.
- Pour donner des dépendances aux contrôleurs, passer une fabrique en troisième argument : elle
  reçoit le nom complet de la classe et renvoie le contrôleur.

```php
$factory = fn (string $class): AbstractController => match ($class) {
    GetItemController::class => new GetItemController($repository),
    default => new $class(),
};
$router = new Router($routes, 'MyApp\\Controllers\\', $factory);
```

## Base de données

`Database\Database` enveloppe PDO. Les requêtes sont de **vraies requêtes préparées** : les valeurs
passent toujours par le tableau de paramètres, jamais collées dans le texte SQL. Une erreur SQL
lance une `PDOException`.

```php
$db = Database::connect('pgsql:host=db;dbname=app', $user, $password);

$item = $db->fetchOne('SELECT * FROM items WHERE id = ?', [12]);      // une ligne, ou null
$items = $db->fetchAll('SELECT * FROM items WHERE owner = :owner', ['owner' => 'alice']);
$db->run('UPDATE items SET done = ? WHERE id = ?', [true, 12]);      // renvoie le PDOStatement
```

`transaction()` enregistre tout, ou rien du tout si une exception est lancée (elle est ensuite
relancée telle quelle) :

```php
$id = $db->transaction(function () use ($db): int {
    $db->run('INSERT INTO items (name) VALUES (?)', ['nouveau']);
    return (int) $db->fetchOne('SELECT MAX(id) AS id FROM items')['id'];
});
```

Une transaction ne s'ouvre pas dans une autre : l'appel intérieur lance une `PDOException` et
tout est annulé. `runScript()` exécute un fichier de plusieurs instructions (une migration) ;
il est réservé au SQL écrit par les développeurs, sans aucune valeur reçue de l'extérieur.

## Tests

```bash
php framework-php/tests/run.php
```

Chaque fichier `tests/*Test.php` renvoie un tableau « nom du test => fonction » ; un test échoue
s'il lance une exception. Aucune bibliothèque de test n'est nécessaire.
