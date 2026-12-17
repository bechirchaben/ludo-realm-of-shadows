# Changelog — framework-php

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versions : [SemVer](https://semver.org/lang/fr/) · Tags : `php-vX.Y.Z`

## [Non publié]

### Ajouté
- Noyau HTTP : `Request`, `Response`, `AbstractController`, `HttpException` et `ErrorResponder`
  (toutes les erreurs en JSON, de la même forme ; une erreur imprévue ne révèle jamais son message).
- Routeur : routes JSON par module (`Router::loadRoutes`), paramètres `{id}`, choix par méthode,
  404 et 405 en `HttpException`, fabrique de contrôleurs facultative.
- Base de données : `Database` (PDO, vraies requêtes préparées, `fetchOne`, `fetchAll`,
  `transaction` avec annulation automatique, `runScript` pour les migrations).
- Lanceur de tests sans bibliothèque externe : `php framework-php/tests/run.php`.
