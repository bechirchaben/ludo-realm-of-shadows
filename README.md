# Ludo: Realm of Shadows

Jeu de plateau multijoueur en ligne (2 à 4 joueurs, tour par tour) — projet semestriel S1, 3e année, École .decode.

Le projet repose sur **trois frameworks maison**, indépendants du jeu :

| Framework | Rôle | Responsable |
|---|---|---|
| [`framework-php`](framework-php/) | routeur, conteneur, middlewares, événements, Request/Response, PDO, constructeur de requêtes, migrations, CLI | @bechirchaben |
| [`framework-js`](framework-js/) | composants, DOM virtuel, store, routeur, client HTTP, type_checker | @OTCHO00 |
| [`framework-sass`](framework-sass/) | tokens, mixins, fonctions, grille, composants | @Florian-lu |

## Installer

Prérequis : Git, Docker Desktop (lancé) et Node.js (pour `node --check`). PHP, PostgreSQL et Dart Sass n'ont pas besoin
d'être installés : ils tournent dans Docker. Aucune bibliothèque externe à installer (voir `CLAUDE.md`, « Technologies
autorisées »).

## Lancer le projet (une commande)

Docker Desktop ouvert, depuis la racine du projet :

```bash
cp .env.example .env        # la première fois seulement
docker compose --env-file .env -f framework-docker/compose.yaml up -d --build
```

Puis ouvrir http://localhost:8080. Pour essayer seul, ouvrir **2 à 4 onglets** : chaque onglet est un joueur. Le
premier crée la partie, les autres la rejoignent avec le code, puis le premier clique sur « Lancer la partie ».

Pour arrêter : `docker compose --env-file .env -f framework-docker/compose.yaml down`. Détails :
[framework-docker/README.md](framework-docker/README.md).

## Vérifier

| Quoi | Commande |
|---|---|
| Syntaxe d'un fichier PHP (PowerShell) | `docker run --rm -v "${PWD}:/app" -w /app php:8.3-cli php -l <fichier.php>` |
| Syntaxe d'un fichier PHP (Git Bash) | `MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app" -w /app php:8.3-cli php -l <fichier.php>` |
| Syntaxe d'un module JS | `node --check <fichier.js>` |
| Compilation Sass | voir `CLAUDE.md`, « Stack et commandes » (commande provisoire) |
| Guide de style du framework SASS (Docker Desktop lancé) | `docker compose --env-file .env -f framework-docker/compose.yaml run --rm --no-deps init sass --no-source-map framework-sass/src/main.scss framework-sass/dist/main.css`, puis ouvrir `framework-sass/design-guide.html` dans le navigateur (`dist/` n'est pas versionné) |
| Règles du jeu (jeu lancé) | `docker compose --env-file .env -f framework-docker/compose.yaml exec php php game/api/checks/run.php` |
| API, parties complètes (jeu lancé, environ 3 min) | `docker compose --env-file .env -f framework-docker/compose.yaml exec php php game/api/checks/http.php` |
| Framework PHP (SQLite en mémoire, Git Bash) | `MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app" -w /app php:8.3-cli php framework-php/tests/run.php` |
| Commandes du framework PHP (migrations, routes) | `php framework-php/bin/console help` (dans le conteneur `php`) |
| JavaScript : framework et modules du jeu | `npm test` |
| Framework JS dans un vrai navigateur (jeu lancé) | http://localhost:8080/framework-js/tests/index.html |
| Page d'exemple du framework JS | `node framework-js/serve.js`, puis http://localhost:8140 |

La CI refait ces vérifications à chaque pull request (`.github/workflows/ci.yml`).

## Arborescence

```
/framework-php     routeur, conteneur, middlewares, événements, Request/Response, PDO, migrations, CLI
/framework-js      composants, DOM virtuel, store, routeur, client HTTP, type_checker
/framework-sass    tokens, mixins, fonctions, grille, composants
/framework-docker  lancement du jeu : Nginx, PHP, PostgreSQL, compilation Sass
/game/api          contrôleurs et règles du jeu (PHP) — routes/ : un fichier par module
/game/front        écrans du jeu (src/ = JS, styles/ = SASS)
/demo-app          mini-application de généricité (< 300 lignes)
/docs              dossier, ADR, OpenAPI, guides, journaux
/no-code           exports des scénarios n8n
/scripts           outils de l'équipe (mise en place GitHub…)
.env.example
composer.json      chargement automatique des classes PHP
CLAUDE.md          instructions pour les assistants de code
```

## Travailler sur le projet

1. Lire **[CONTRIBUTING.md](CONTRIBUTING.md)** : branches, commits, pull requests, stratégie anti-conflits.
2. Consulter **[docs/TACHES.md](docs/TACHES.md)** : qui fait quoi, sprint par sprint.
3. Suivre l'avancement sur le tableau **GitHub Projects** du dépôt.
4. Avec Claude Code : la méthode (chef de projet + agents `backend`, `frontend`, `verificateur-qualite`) est décrite
   dans **[CLAUDE.md](CLAUDE.md)** ; l'avancement dans **[PROGRESS.md](PROGRESS.md)** ; le contrat d'API dans
   **[docs/api.md](docs/api.md)**.

## Équipe

- Bach — [@bechirchaben](https://github.com/bechirchaben)
- [@OTCHO00](https://github.com/OTCHO00)
- [@Florian-lu](https://github.com/Florian-lu)

## Échéances

| Jalon | Date |
|---|---|
| Fin sprint 1 (conception + frameworks v0.1.0) | 20 décembre 2026 |
| Fin sprint 2 (tranche verticale + richesse du jeu) | 3 janvier 2027 |
| Rendu final | **19 janvier 2027** |
| Soutenance | 26 janvier 2027 |
