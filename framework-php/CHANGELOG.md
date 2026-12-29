# Changelog — framework-php

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versions : [SemVer](https://semver.org/lang/fr/) · Tags : `php-vX.Y.Z`

## [Non publié]

### Ajouté
- (29/12) Conteneur d'injection `App\Lib\Container\Container` : `get()` fabrique une classe en lisant son
  constructeur (dépendances fabriquées à leur tour, objets partagés), `set()` pour ce qui ne se devine pas
  (interface, valeur simple, objet à paramètres), `has()` ; erreurs claires (`\LogicException`) pour une classe
  inconnue, une interface non liée, un paramètre impossible à deviner et une dépendance circulaire (avec la
  chaîne). Utilisable comme fabrique du routeur : `new Router($routes, $namespace, $container->get(...))`.
- (29/12) Middlewares : contrat `App\Lib\Middleware\Middleware` (`process(Request, callable $next)`) et
  `MiddlewareChain`, qui les enchaîne dans l'ordre d'ajout ; un middleware peut répondre sans appeler `$next`.
- (29/12) Middlewares par route : clé facultative `"middlewares"` (liste de noms complets de classes) dans le JSON
  des routes ; le contrôleur n'est fabriqué que si aucun d'eux n'a répondu. La fabrique passée au routeur
  (`controllerFactory`) doit alors savoir créer aussi ces middlewares : le conteneur le fait. Les routes sans
  cette clé marchent comme avant.
- (29/12) Répartiteur d'événements `App\Lib\Event\EventDispatcher` : `listen(Classe::class, $écouteur)` et
  `dispatch($événement)`, écouteurs appelés dans l'ordre d'inscription, événement rendu.
- (29/12) Contrôles du framework : `tests/run.php` (conteneur, middlewares, événements, base de données, console),
  sans outil externe ; SQLite en mémoire, et une vraie base PostgreSQL de test si `FRAMEWORK_PG_DSN` est donné.
- (29/12) Constructeur de requêtes `App\Lib\Database\QueryBuilder` (`$db->table('items')`) : `select`, `where`
  (opérateurs autorisés, `IS NULL`), `whereIn`, `orderBy`, `limit`, `get`, `first`, `count`, `insert` (rend la ligne,
  `RETURNING *` : PostgreSQL, ou SQLite 3.35 et plus récent), `update`, `delete`, et `toSql()` (SQL et valeurs sans
  exécuter). Valeurs toujours liées ; noms, opérateurs et valeurs vérifiés par `SqlGuard` ; `update` et `delete`
  sans `where` refusés. Une seule table : ni jointure ni sous-requête. Noms non mis entre guillemets : un mot réservé
  (`order`, `user`) comme nom de colonne demande du SQL écrit à la main.
- (29/12) `App\Lib\Database\Repository` abstrait : `find`, `findBy`, `findAll`, `insert`, `update`, `delete` ; la
  classe fille donne sa table (et sa clé primaire si ce n'est pas `id`) et peut redéfinir `fromRow()` pour rendre des
  objets.
- (29/12) `App\Lib\Database\Migrator` générique : même table `schema_migrations`, même nom de fichier
  (`AAAAMMJJ_HHMM_description.sql`), même ordre, une transaction par fichier, verrou `pg_advisory_lock` réglable
  (`null` le désactive). Refuse un dossier absent et un fichier sans instruction (vide ou seulement des commentaires `--` ou
  `/* */`). Une migration ne doit pas contenir son propre `COMMIT`.
- (29/12) Console `bin/console` (`App\Lib\Cli`) : `migrate <dossier>`, `make:migration <description> <dossier>`,
  `routes <fichier.json>...`, `help` ; code de sortie 0 ou 1, erreurs sur STDERR.
- (29/12) `Database::table()`, `Database::driver()` et `Database::fromEnvironment()` (`DB_DSN`, sinon PostgreSQL avec
  `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`).
- (29/12) Exemple : middleware global `AccessLog` (journal d'accès), middleware de route `RequireAuthorization`
  (401 sur `DELETE /contact` sans en-tête `Authorization`), événement `ContactCreated` journalisé ; contrôleurs
  de contacts fabriqués par le conteneur.
- (29/12) Exemple des contacts : `ContactStore` (rangement des fichiers) et `ContactInput` (vérification des
  données reçues), partagés par les quatre contrôleurs de contacts.

### Modifié
- (29/12) `Router::validateRoute()` devient publique et statique (vérification d'une route, partagée avec la
  commande `routes`).
- (29/12) Fabrique du routeur (`controllerFactory`) : type `Closure(string): object` (elle crée aussi les
  middlewares de route) ; si elle rend un objet du mauvais type, erreur claire (`\LogicException` « La fabrique
  n'a pas rendu un contrôleur / un middleware pour … »). La fabrique par défaut (`new` sans argument) ne convient
  qu'aux classes sans paramètre obligatoire.
- (29/12) Exemple : les contrôleurs de contacts reçoivent leurs dépendances (`ContactStore`, `EventDispatcher`)
  par leur constructeur ; `src/index.php` les fait fabriquer par le conteneur (`new Router()` seul ne suffit
  plus pour ces routes).
- (29/12) `Router::main()` répond aux routes inconnues (404) et aux mauvaises méthodes (405) au format d'erreur JSON
  unique d'`ErrorResponder`, au lieu de « route not found » et « invalid method » en texte brut. Il est gardé pour
  la compatibilité : préférer `Router::dispatch()`.
- (29/12) Erreurs de configuration du routeur : `\RuntimeException` (fichier de routes absent ou illisible) et
  `\LogicException` (route mal écrite, contrôleur introuvable) au lieu de `\Exception` avec un code 500.
- (29/12) Exemple : `src/index.php` passe par `Router::dispatch()` et `ErrorResponder`, comme le point d'entrée du
  jeu (`Content-Type` avec `charset=utf-8`, aucun pour une réponse vide, `Cache-Control: no-store`).
- (29/12) Exemple des contacts : un message est désigné par `?id=` (identifiant tiré au hasard, rendu à la création :
  `201 {"id": "..."}`) au lieu de `?file=` ; erreurs au format JSON unique : 415 (mauvais type de contenu), 422
  (donnée invalide, avec le détail par champ, y compris un `?id[]=x` qui n'est pas un texte), 404 (contact
  introuvable). La liste est triée par date de création. `/` et `/users` répondent en JSON.

### Corrigé
- (29/12) `declare(strict_types=1);` dans tous les fichiers PHP ; faux chemins « // app/src/... » retirés.
- (29/12) `Request` : plus d'erreur de type si le corps ne peut pas être lu (corps vide), si `REQUEST_URI` ou
  `REQUEST_METHOD` manquent (`/` et `GET`), ou si `getallheaders()` n'existe pas (en-têtes relus dans `$_SERVER`) ;
  types des tableaux précisés (PHPDoc).
- (29/12) Exemple des contacts : double `return` retiré ; longueurs maximales vérifiées ; erreurs d'écriture et
  de suppression signalées (500 journalisée) au lieu d'être ignorées ou prises pour un 404.
- (29/12) `.htaccess` : extension `ico` (et non `icon`).

### Sécurité
- (29/12) Exemple : le message d'une erreur interne n'est plus envoyé au client (il va dans le journal) et
  `display_errors` est coupé.
- (29/12) Exemple des contacts : le nom du fichier n'est plus construit avec l'e-mail reçu mais avec un identifiant
  aléatoire (`bin2hex(random_bytes(16))`) ; tout identifiant reçu est vérifié (32 caractères hexadécimaux) avant de
  construire un chemin ; dossier créé en `0750` au lieu de `0777`.
- (29/12) `.htaccess` : accès direct interdit (403) à `config/`, `var/`, `vendor/`, `src/`, `tests/`,
  `composer.json`, `composer.lock` et `CHANGELOG.md` ; la réécriture vers `src/index.php` s'arrête par le drapeau
  `END` (Apache 2.4), sans dépendre d'une variable d'une réécriture précédente.
