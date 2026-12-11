# Ludo: Realm of Shadows

Jeu de plateau multijoueur en ligne (3 à 4 joueurs, tour par tour) — projet semestriel S1, 3e année, École .decode.

Le projet repose sur **trois frameworks maison**, indépendants du jeu :

| Framework | Rôle | Responsable |
|---|---|---|
| [`framework-php`](framework-php/) | routeur, conteneur, Request/Response, PDO, validation, CLI | @bechirchaben |
| [`framework-js`](framework-js/) | composants, DOM virtuel, store, routeur, client HTTP, type_checker | @OTCHO00 |
| [`framework-sass`](framework-sass/) | tokens, mixins, fonctions, grille, composants | @Florian-lu |

## Lancer le projet (une commande)

```bash
cp .env.example .env
docker compose up -d --build
```

Puis ouvrir http://localhost:8080. Comptes de test : voir `docs/comptes-test.md`.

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
2. Consulter **[docs/TACHES.md](docs/TACHES.md)** : qui fait quoi, sprint par sprint (plan détaillé : [docs/SPRINTS.md](docs/SPRINTS.md)).
3. Suivre l'avancement sur le tableau **GitHub Projects** du dépôt.

## Équipe

- Bach — [@bechirchaben](https://github.com/bechirchaben)
- [@OTCHO00](https://github.com/OTCHO00)
- [@Florian-lu](https://github.com/Florian-lu)

## Échéances

| Jalon | Date |
|---|---|
| Fin sprint 0 (cadrage et conception) | 13 décembre 2026 |
| Fin sprint 1 (frameworks v0.1.0) | 20 décembre 2026 |
| Fin sprint 2 (tranche verticale jouable) | 27 décembre 2026 |
| Fin sprint 3 — **jeu terminé** | **4 janvier 2027** |
| Rendu final | **19 janvier 2027** |
| Soutenance | 26 janvier 2027 |
