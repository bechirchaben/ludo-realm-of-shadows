# Suivi du projet

Dernière mise à jour : 11 décembre 2026 (sprint 1).

## Avancement du plan

| # | Étape | État |
|---|---|---|
| 0 | Mise en place (méthode, agents, documents) | Fait — commits `f377196` et `591c0a8`, branche `docs/methode-claude` (pas encore fusionnée) |
| 1 | Frameworks fournis dans le dépôt | Fait (en attente de commit pour PHP et JS) — branche `feat/frameworks-origine` |
| 2 | Lancement Docker (Bach) | À faire — `docker-compose.yml` absent |
| 3 | Framework SASS v0.1.0 + charte | En cours — configuration et thèmes faits ; grille, mixins, composants à faire |
| 4 | Frameworks PHP et JS v0.1.0 | À faire — défauts d'origine listés dans « Problèmes connus » |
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
| — | Aucune tâche en cours | — |

## Ce qui fonctionne

- **Framework SASS, version d'origine** (11/12/2026, demande de Florian) : copie du framework du cours dans
  `framework-sass/` (commit `d068bf7`, branche `feat/framework-sass-base`, pas encore fusionnée dans `main`).
- **Framework SASS configurable** (11/12/2026, demande de Florian) : couleurs et polices réglables depuis le jeu,
  plus de Google Fonts, thème forcé avec `data-theme` (commit `ec9e653`, même branche). Vérifié : compilation sans
  erreur avec et sans configuration, aucun mot du jeu dans `framework-sass/src`. Pas encore vu dans un navigateur.
- **Charte graphique « Clair de lune »** (11/12/2026) : `docs/identite.md` (couleurs jour/nuit, 4 camps, polices,
  accessibilité). Fichier écrit, **pas encore commité** (prévu sur la branche `docs/identite-studio`).
- **Framework PHP, version d'origine** (11/12/2026, accord de Bach) : copie de `Documents\php-framework\app` de
  Florian dans `framework-php/`, sans `vendor/` (branche `feat/frameworks-origine`). Vérifié : copie identique
  (`diff -r`), `php -l` sans erreur sur les 11 fichiers, aucun mot du jeu. Pas encore lancé (il faut
  `composer dump-autoload` et Docker).
- **Framework JS, version d'origine** (11/12/2026, accord de @OTCHO00) : `web_api` copié dans `framework-js/src/`.
  Vérifié : identique à la dernière version du dépôt du prof (https://github.com/kmarques/decode-js, 07/12/2026),
  `node --check` sans erreur sur les 8 fichiers JS, aucun mot du jeu. Pas encore ouvert dans un navigateur.

- **Framework SASS corrigé** (11/12/2026, demande de Florian) : ramené dans la branche `feat/frameworks-origine`
  (fichiers pas encore commités) et corrigé : focus visible, reset allégé (gras, italique, listes, champs bordés),
  boutons (tailles, désactivé, survol lisible), liens soulignés, `prefers-reduced-motion`, `.visually-hidden`,
  pages de démonstration en français sans image externe. Vérifié : compilation avec et sans configuration, contrastes
  calculés ≥ 4,5:1 (texte) et ≥ 3:1 (contours) en clair et en sombre, HTML bien formé, aucun mot du jeu
  (vérificateur : OK). Vu dans le navigateur par Florian : en attente de son retour.

## Ce qui reste à faire

- Framework PHP : ajouter les classes de données (entités, repositories) et l'accès PostgreSQL en requêtes
  préparées ; déplacer les exemples (contacts, utilisateurs) vers `demo-app/` (agent backend, avec accord).
- Framework JS : corriger les défauts d'origine ; déplacer les vues d'exemple vers `demo-app/` (agent frontend,
  avec accord).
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
- 11/12/2026 — Framework SASS, détails restants : sélecteur de `src/base/forms.scss` sur une seule longue ligne ;
  partiels sans tiret bas (`button.scss` au lieu de `_button.scss`) ; une liste avec n'importe quelle classe perd ses
  puces (choix voulu) ; boutons de formulaire sans classe sans style (future tâche formulaires) ; `primary` clair à
  4,50:1 pile.
- 11/12/2026 — `_to_delete/` (copie du dépôt, `.git` compris) n'est exclu que sur le poste de Florian
  (`.git/info/exclude`). Piste : le ranger hors du dépôt. (Les PDF sont maintenant ignorés par `.gitignore`.)
- 11/12/2026 — Framework PHP d'origine, à corriger à l'étape 4 : `index.php` renvoie le message interne des
  erreurs 500 au client ; `Content-Type: application/json` envoyé avec du texte brut ; format d'erreur non uniforme
  et 400 au lieu de 422 ; nom de fichier des contacts construit avec l'e-mail (non vérifié), `mkdir 0777`,
  `return` en double ; pas de `declare(strict_types=1)` ; `.htaccess` ne protège pas `config/` ; routeur limité
  aux URL exactes ; pas encore de PDO, de conteneur ni de validation ; espace de noms `App\` qui mélange outils et
  exemples.
- 11/12/2026 — Framework JS d'origine, à corriger à l'étape 4 : écouteurs sur `window` jamais retirés (routeurs),
  `replaceChild` fragile, `Page1Class.js` ne s'exécute pas, `index.html` en `lang="en"` avec le titre
  « Document », cellules cliquables seulement à la souris, `architecture.md` propose `npx serve` (outil externe).
