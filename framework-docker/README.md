# Docker du projet

Lance tout le jeu en une commande : serveur web, PHP et base PostgreSQL. Adapté du TP Docker de Florian.

## Lancer

Docker Desktop ouvert, depuis la racine du projet :

```bash
cp .env.example .env        # la première fois seulement
docker compose --env-file .env -f framework-docker/compose.yaml up -d --build
```

Ouvrir http://localhost:8080. Pour arrêter : la même commande avec `down` à la place de `up -d --build`
(les parties sont gardées ; `down -v` efface aussi la base).

Si le port 8080 est déjà pris, ajouter `APP_PORT=8090` dans `.env`.

## Les services

| Service | Rôle |
|---|---|
| `db` | PostgreSQL 18. Pas de port publié : seul PHP peut la joindre |
| `init` | Passe une fois puis s'arrête : chargement des classes, compilation Sass, migrations |
| `php` | PHP-FPM 8.3, exécute l'API. Attend que `init` ait réussi |
| `nginx` | Donne les fichiers au navigateur et passe `/api/` à PHP |

Deux réseaux : `web` (Nginx ↔ PHP) et `db` (PHP ↔ PostgreSQL). Nginx ne peut pas joindre la base.

## Après une modification

- PHP, JS, HTML : recharger la page suffit.
- Sass ou nouvelle migration : relancer la commande de lancement (elle refait passer `init`).

## Ce qui change par rapport au TP

| TP vidéo | Ici | Pourquoi |
|---|---|---|
| 2 Nginx + 2 PHP | 1 + 1 | Le jeu a une seule adresse |
| MySQL 8.4 | PostgreSQL 18 | Base choisie par l'équipe |
| Node + npm | Dart Sass seul | Pas de paquet npm dans le projet |
| `migrate:fresh` à chaque lancement | Seulement les nouvelles migrations | Ne pas effacer les parties |
| Application Laravel | Le jeu | Laravel est interdit par le sujet |
