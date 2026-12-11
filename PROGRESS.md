# Suivi du projet

Dernière mise à jour : 11 décembre 2026 (sprint 1).

## Avancement du plan

| # | Étape | État |
|---|---|---|
| 0 | Mise en place (méthode, agents, documents) | En cours — branche `docs/methode-claude`, en attente de commit |
| 1 | Frameworks fournis dans le dépôt | En cours — SASS fait ; PHP choisi (version de Florian), copie après accord de Bach ; JS à retrouver |
| 2 | Lancement Docker (Bach) | À faire — `docker-compose.yml` absent |
| 3 | Framework SASS v0.1.0 + charte | En cours — configuration et thèmes faits ; grille, mixins, composants à faire |
| 4 | Frameworks PHP et JS v0.1.0 | À faire — bloqué par l'étape 1 |
| 5 | Comptes | À faire |
| 6 | Salon et salle d'attente | À faire |
| 7 | Partie : tour, dé, déplacement, capture | À faire |
| 8 | Cartes, capacités, Tour Nocturne | À faire — règles à trancher en équipe |
| 9 | Fin de partie, rejeu, classement, profil | À faire |
| 10 | Chat, modération no code, IA | À faire |
| 11 | Accessibilité et finitions, demo-app | À faire |

Critères de validation de chaque étape : voir `docs/architecture.md`.

## Tâches en cours (réservation des fichiers)

Tenu par l'agent principal (règle : `CLAUDE.md`, section 5). Un fichier ne peut apparaître que dans une seule ligne.

| Agent | Objectif | Fichiers réservés |
|---|---|---|
| Agent principal | Mise en place de la méthode | `CLAUDE.md`, `README.md`, `PROGRESS.md`, `docs/architecture.md`, `docs/decisions.md`, `docs/api.md`, `.claude/agents/*.md` |

## Ce qui fonctionne

- **Framework SASS, version d'origine** (11/12/2026, demande de Florian) : copie du framework du cours dans
  `framework-sass/` (commit `d068bf7`, branche `feat/framework-sass-base`, pas encore fusionnée dans `main`).
- **Framework SASS configurable** (11/12/2026, demande de Florian) : couleurs et polices réglables depuis le jeu,
  plus de Google Fonts, thème forcé avec `data-theme` (commit `ec9e653`, même branche). Vérifié : compilation sans
  erreur avec et sans configuration, aucun mot du jeu dans `framework-sass/src`. Pas encore vu dans un navigateur.
- **Charte graphique « Clair de lune »** (11/12/2026) : `docs/identite.md` (couleurs jour/nuit, 4 camps, polices,
  accessibilité). Fichier écrit, **pas encore commité** (prévu sur la branche `docs/identite-studio`).

## Ce qui reste à faire

- Framework PHP : copier tel quel `Documents\php-framework\app` de Florian dans `framework-php/` (commit « version
  d'origine »), **après l'accord de Bach** ; ensuite, ajouter les classes de données (entités, repositories) et
  l'accès PostgreSQL (agent backend, avec accord).
- Framework JS : retrouver la bonne version (copie repérée : `Desktop\projet semestriel\framework\web_api`) et la
  copier avec l'accord de @OTCHO00.
- Commiter `docs/identite.md` et la mise en place de la méthode ; ouvrir les pull requests.
- Framework SASS : grille, mixins (responsive, focus visible), composants génériques (champ, conteneur, modale,
  notification, badge, avatar, onglets), tailles de bouton, `prefers-reduced-motion`.
- Trancher en équipe les décisions sur les règles du jeu (document en ligne « Règles du jeu : décisions à trancher »,
  https://claude.ai/artifact/QEkwXiL9219udfmMnQipeG, partagé par Florian).
- Versionner le cahier des charges de l'équipe dans `docs/` (il est cité par `docs/api.md` et `docs/architecture.md`).
- Ajouter au contrat d'API les routes manquantes (signalement, export RGPD, historique, revanche) avec Bach.

## Problèmes connus

- 11/12/2026 — L'image `php:8.3-cli` n'a pas l'extension PostgreSQL (`pdo_pgsql`) : suffisant pour `php -l`, mais
  l'image du `docker-compose.yml` devra l'ajouter (à dire à Bach).
- 11/12/2026 — `docker-compose.yml` absent : le projet ne se lance pas encore (tâche de Bach).
- 11/12/2026 — Le compilateur Sass vient du dossier de cours de Florian : les autres membres n'ont pas la même
  commande. Piste : service Sass dans Docker (avec Bach).
- 11/12/2026 — Contradiction entre le `CLAUDE.md` de l'équipe et le cahier des charges : Tour Nocturne état ou
  indicateur, noms des tables (`actions` / `coups`, `games.version` / `parties.version_etat`). À trancher en équipe.
- 11/12/2026 — `framework-sass/design-guide.html` utilise des tailles de bouton `--sm` / `--lg` qui n'existent pas,
  et des liens `href="'#"` mal écrits.
- 11/12/2026 — Fichiers non suivis à ne pas commiter : les 2 PDF à la racine (non ignorés). `_to_delete/` (copie
  du dépôt, `.git` compris) n'est exclu que sur le poste de Florian (`.git/info/exclude`). Piste : les ranger hors
  du dépôt.
