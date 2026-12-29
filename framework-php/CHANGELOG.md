# Changelog — framework-php

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versions : [SemVer](https://semver.org/lang/fr/) · Tags : `php-vX.Y.Z`

## [Non publié]

### Ajouté
- (29/12) Exemple des contacts : `ContactStore` (rangement des fichiers) et `ContactInput` (vérification des
  données reçues), partagés par les quatre contrôleurs de contacts.

### Modifié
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
