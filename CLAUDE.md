# CLAUDE.md — instructions pour les assistants de code

> Fichier versionné, mis à jour à chaque sprint (issue dédiée). Dernière mise à jour : sprint 1.

## Le projet

Jeu de plateau multijoueur en ligne, tour par tour, 3 à 4 joueurs. Trois frameworks maison
(PHP, JS, SASS) + le jeu qui les utilise. Tout tourne dans Docker Compose.

## Règles non négociables

1. **Aucun mot propre au jeu** (pion, dé, carte, plateau, personnage, piège…) dans
   `framework-php/`, `framework-js/`, `framework-sass/`. Les frameworks doivent servir à n'importe quelle application.
2. **Le serveur est l'arbitre.** Toutes les règles du jeu sont dans `game/api/` (PHP).
   Le JS calcule seulement l'aperçu des déplacements, revérifié par le serveur.
3. **Le dé est tiré côté serveur** et enregistré dans `actions` (rejeu = relecture de l'historique).
4. **Information cachée** : l'API renvoie à chaque joueur une vue filtrée (mains adverses = nombre de cartes).
5. **Concurrence** : verrouillage optimiste avec la colonne `games.version` (`UPDATE … WHERE version = ?` dans une transaction).
6. Pas de bibliothèque externe côté runtime : Composer sert uniquement à l'autoload PSR-4 et à PHPStan.

## Conventions

- PHP 8.3, `declare(strict_types=1);`, PSR-4, PSR-12.
- JS ES6 en modules (`import`/`export`), pas de framework externe.
- SASS : architecture 7-1, nommage BEM, un partiel par composant.
- Routes API : un fichier par module dans `game/api/routes/`.
- Migrations : un fichier par changement, `AAAAMMJJ_HHMM_description.sql`, jamais modifiées après fusion.
- Commits : Conventional Commits, portées `php js sass api front db nocode ia docker docs ci demo`.

## Machines à états

- Partie : `waiting → ready → playing ⇄ night → finished` (ou `abandoned`)
- Tour : `draw → action → roll → move → resolve` ; l'expiration du délai (45 s) déclenche l'action automatique.

## Ce que l'assistant ne doit pas faire

- Modifier une migration existante, le `docker-compose.yml` ou un fichier hors de la tâche demandée.
- Ajouter une dépendance sans le signaler.
- Écrire du code que l'auteur de la PR ne saurait pas expliquer à l'oral.
