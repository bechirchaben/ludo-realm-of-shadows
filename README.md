# Ludo: Realm of Shadows

Jeu de plateau multijoueur en ligne (3 à 4 joueurs, tour par tour) — projet semestriel S1, 3e année, École .decode.

Le projet repose sur **trois frameworks maison**, indépendants du jeu :

| Framework | Rôle | Responsable |
|---|---|---|
| [`framework-php`](framework-php/) | routeur, conteneur, Request/Response, PDO, validation, CLI | @bechirchaben |
| [`framework-js`](framework-js/) | composants, DOM virtuel, store, routeur, client HTTP, type_checker | @OTCHO00 |
| [`framework-sass`](framework-sass/) | tokens, mixins, fonctions, grille, composants | @Florian-lu |

## Installer

Prérequis : Git, Docker Desktop (lancé) et Node.js (pour `node --check`). La compilation Sass demande Dart Sass :
commande commune à venir (voir `CLAUDE.md`). PHP n'a pas besoin
d'être installé : il tourne dans Docker. Aucune bibliothèque externe à installer (voir `CLAUDE.md`, « Technologies
autorisées »).

## Lancer le projet (une commande)

```bash
cp .env.example .env
docker compose up -d --build
```

Puis ouvrir http://localhost:8080. Comptes de test : voir `docs/comptes-test.md`.

> **Pas encore possible** : le `docker-compose.yml` est en cours (tâche de Bach, sprint 1).

### En attendant : voir le plateau (page de test)

Depuis Git Bash, à la racine du projet, Docker Desktop lancé :

```bash
# 1. Compiler les styles du jeu (commande provisoire, voir CLAUDE.md)
node "C:/Users/isafl/Documents/Cours/SASS/TP2-framework-master/node_modules/sass/sass.js" --no-source-map game/front/styles/main.scss public/build/app.css
# 2. Lancer un petit serveur web
MSYS_NO_PATHCONV=1 docker run --rm -d --name ludo-test-plateau -p 8000:8000 -v "$(pwd -W):/app" -w /app php:8.3-cli php -S 0.0.0.0:8000
```

Ouvrir http://localhost:8000/game/front/ , puis arrêter le serveur avec `docker stop ludo-test-plateau`.

## Vérifier

| Quoi | Commande |
|---|---|
| Syntaxe d'un fichier PHP (PowerShell) | `docker run --rm -v "${PWD}:/app" -w /app php:8.3-cli php -l <fichier.php>` |
| Syntaxe d'un fichier PHP (Git Bash) | `MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app" -w /app php:8.3-cli php -l <fichier.php>` |
| Syntaxe d'un module JS | `node --check <fichier.js>` |
| Compilation Sass | voir `CLAUDE.md`, « Stack et commandes » (commande provisoire) |
| Géométrie du plateau | `node game/front/src/board/boardGeometry.check.js` |

La CI refait ces vérifications à chaque pull request (`.github/workflows/ci.yml`).

## Arborescence

```
/framework-php     routeur, conteneur, Request/Response, PDO, validation, CLI
/framework-js      composants, DOM virtuel, store, routeur, client HTTP, type_checker
/framework-sass    tokens, mixins, fonctions, grille, composants
/game/api          contrôleurs et règles du jeu (PHP) — routes/ : un fichier par module
/game/front        écrans du jeu (src/ = JS, styles/ = SASS)
/demo-app          mini-application de généricité (< 300 lignes)
/docs              dossier, ADR, OpenAPI, guides, journaux
/no-code           exports des scénarios n8n
/scripts           outils de l'équipe (mise en place GitHub…)
docker-compose.yml
.env.example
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
