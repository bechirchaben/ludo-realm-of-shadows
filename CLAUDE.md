# CLAUDE.md — Ludo: Realm of Shadows — règles de développement

> Fichier versionné, partagé par toute l'équipe, mis à jour à chaque sprint (issue dédiée). Dernière mise à jour :
> sprint 1 (13 décembre 2026 : lancement par `framework-docker/`).

Jeu de plateau multijoueur en ligne, tour par tour, 2 à 4 joueurs : un Ludo où chaque joueur dirige 4 héros (Cheval,
Chevalier, Mage, Voleur), avec des cartes et un Tour Nocturne. Projet semestriel S1 de 3e année, École .decode.
Trois frameworks (PHP, JS, SASS), fournis par les profs puis améliorés par l'équipe, et le jeu qui les utilise.

Ce fichier est la référence permanente pour toutes les sessions et tous les agents. En cas de doute, il prime sur les
habitudes personnelles.

## Règles non négociables (équipe)

1. **Aucun mot propre au jeu** (pion, dé, carte, plateau, joueur, héros, personnage, piège…) dans `framework-php/`,
   `framework-js/`, `framework-sass/`. Les frameworks doivent servir à n'importe quelle application. Cela vaut en
   français comme en anglais (pawn, dice, board, player, hero, trap…) ; le conteneur d'interface générique du
   framework SASS s'appelle `panel` (pas `card`).
2. **Le serveur est l'arbitre.** Toutes les règles du jeu sont dans `game/api/` (PHP). Le JS calcule seulement
   l'aperçu des déplacements, revérifié par le serveur.
3. **Le dé est tiré côté serveur** et enregistré dans `actions` (rejeu = relecture de l'historique).
4. **Information cachée** : l'API renvoie à chaque joueur une vue filtrée (mains adverses = nombre de cartes).
5. **Concurrence** : verrouillage optimiste avec la colonne `games.version` (`UPDATE … WHERE version = ?` dans une
   transaction).
6. Pas de bibliothèque externe côté runtime : Composer sert uniquement à l'autoload PSR-4 et à PHPStan.

## Technologies autorisées

**Backend : uniquement PHP et SQL, avec le framework PHP du projet (`framework-php/`). Frontend : uniquement
JavaScript, HTML, Sass et CSS, avec le framework JS du projet (`framework-js/`) et le framework SASS
(`framework-sass/`). Interdit : toute bibliothèque, framework, paquet ou service externe qui n'est pas déjà dans le
projet — pas de `npm install <paquet>`, pas de `composer require`, pas de nouveau lien CDN, pas de code copié d'une
bibliothèque externe. Les frameworks du projet peuvent être utilisés et améliorés ; toute modification du code d'un
framework est d'abord validée par l'utilisateur. Si une fonctionnalité semble demander un outil externe : ne pas le
contourner, le signaler et proposer une solution avec ce qui existe.**

Outils déjà admis (ils ne sont pas embarqués dans le jeu) : Docker Compose, Dart Sass (compilation), Composer
(autoload + PHPStan, seule exception validée le 11/12/2026), PostgreSQL, n8n et le service d'IA prévus au cahier des
charges.

## Utilisateur (le membre de l'équipe qui lance la session)

- Étudiant, parfois débutant : expliquer simplement, **en français**, les étapes importantes. Tous les messages sont
  en français, même les petits points d'étape.
- Demander validation avant tout changement important : nouvelle dépendance, changement d'architecture, suppression de
  fonctionnalité, modification d'un framework, modification hors du projet (configuration globale, installation).
- **Demander avant chaque commit et chaque push.** Une autorisation vaut pour cette fois-là, pas pour la suite.
- L'utilisateur teste lui-même : à la fin de chaque tâche, lui dire quoi essayer et comment.
- Quand plusieurs choix sont possibles : donner une recommandation, pas une longue liste.
- Chaque zone a un responsable humain (`.github/CODEOWNERS`) : Bach (@bechirchaben) pour le PHP, l'API, la base et
  Docker ; @OTCHO00 pour le JS ; @Florian-lu pour le SASS, les styles et le no code. Toucher la zone d'un autre : le
  prévenir d'abord.

## Stack et commandes

Windows 11, PowerShell et Git Bash. PHP 8.3 (`declare(strict_types=1);`), JavaScript ES6 en modules, Dart Sass,
PostgreSQL (`.env.example`), Docker Compose. PHP n'est pas installé sur le poste : il tourne dans Docker.

| Commande | Effet |
|---|---|
| `cp .env.example .env` (une fois) puis `docker compose --env-file .env -f framework-docker/compose.yaml up -d --build` | Installer et lancer (http://localhost:8080) ; compile aussi les styles et applique les migrations |
| `MSYS_NO_PATHCONV=1 docker run --rm -v "$(pwd -W):/app" -w /app php:8.3-cli php -l <fichier.php>` | Vérifier la syntaxe d'un fichier PHP depuis Git Bash (outil Bash des agents ; Docker Desktop lancé) |
| `docker run --rm -v "${PWD}:/app" -w /app php:8.3-cli php -l <fichier.php>` | La même vérification depuis PowerShell |
| `node --check <fichier.js>` | Vérifier la syntaxe d'un module JS |
| `node "C:/Users/isafl/Documents/Cours/SASS/TP2-framework-master/node_modules/sass/sass.js" --no-source-map framework-sass/src/main.scss > /dev/null` | Vérifier que le framework SASS compile, sans rien écrire (provisoire : chemin du poste de Florian, Git Bash) |
| `node "C:/Users/isafl/Documents/Cours/SASS/TP2-framework-master/node_modules/sass/sass.js" --no-source-map game/front/styles/main.scss public/build/app.css` | Compiler les styles du jeu (provisoire, même chemin) ; `public/build/` est généré, jamais modifié à la main |

Sans ce compilateur (autres membres) : la commande de lancement Docker compile les styles.

Tests : aucun outil de test n'est installé. On vérifie avec `php -l`, PHPStan quand il sera configuré, une base de
test PostgreSQL, `node --check`, la compilation Sass et le navigateur. La CI (`.github/workflows/ci.yml`) refait ces
vérifications à chaque pull request.

## Documents de référence

| Fichier | Rôle |
|---|---|
| `README.md` | Installation, lancement, vérifications — toujours à jour |
| `CONTRIBUTING.md` | Branches, commits, pull requests, zones de chaque membre |
| `PROGRESS.md` | Plan, ce qui fonctionne, ce qui reste à faire, problèmes connus, tâches en cours |
| `docs/architecture.md` | Vue d'ensemble, modules, plan par étapes |
| `docs/decisions.md` | Décisions courantes et leurs raisons (les grandes décisions : ADR dans `docs/adr/`) |
| `docs/api.md` | Contrat entre le frontend et le backend (routes, formats JSON, erreurs) |
| `docs/TACHES.md` | Qui fait quoi, sprint par sprint |
| `docs/identite.md` | Charte graphique (couleurs, polices, accessibilité) |

---

## 1. Architecture modulaire

- Chaque module a une responsabilité claire, nommable en une phrase.
- Pas de fichier géant qui regroupe tout.
- Viser **100 à 250 lignes** par fichier quand c'est pertinent. **Au-delà de 300 lignes**, examiner s'il faut
  découper — sans créer artificiellement un fichier par petite fonction.
- Les points d'entrée (`index.php`, `main.js`, `main.scss`) **initialisent et connectent** les modules ; ils ne
  contiennent pas de logique métier.
- Un dossier par domaine ; les modules communiquent par des fonctions et objets explicites, pas par des variables
  globales.

## 2. Séparation des parties

| Partie | Responsabilités |
|---|---|
| `framework-php/` | Outils génériques du serveur : routeur, requête/réponse, conteneur, middlewares, événements, accès aux données (constructeur de requêtes, migrations), CLI |
| `framework-js/` | Outils génériques du navigateur : composants, DOM virtuel, routeur, client HTTP, vérification de types |
| `framework-sass/` | Outils génériques de style : variables, mixins, grille, composants, guide de style |
| `game/api/` | Le serveur du jeu en PHP : routes (un fichier par module), contrôleurs, règles, migrations et données SQL |
| `game/front/` | L'interface du jeu : `src/` (JS), `styles/` (Sass) |
| `framework-docker/` | Lancement du projet : Nginx, PHP, PostgreSQL, compilation Sass |
| `demo-app/` | Mini-application (< 300 lignes) qui prouve que les frameworks sont génériques |

- Le frontend et le backend ne partagent **aucun fichier de code** : ils communiquent uniquement par HTTP, en JSON,
  selon le contrat écrit dans `docs/api.md` (routes préfixées `/api`, format d'erreur unique). Tout changement de ce
  contrat passe par l'agent principal, **avant** le code qui l'utilise.
- Le jeu utilise les frameworks ; un framework n'importe jamais rien de `game/`.
- **Le serveur ne fait jamais confiance au client** : toute donnée reçue est validée (types, bornes, longueurs) ; une
  donnée invalide est refusée avec une erreur claire (HTTP 422), jamais acceptée en silence.

### Sécurité PHP et SQL

- **Requêtes préparées partout** (PDO, paramètres liés) : jamais une donnée collée dans une requête SQL.
- **Validation côté serveur** de toute donnée reçue (corps JSON, paramètres d'URL, en-têtes).
- **Échappement à l'affichage** : `htmlspecialchars` côté PHP s'il produit du HTML ; côté JS, `textContent` (jamais
  `innerHTML` avec une donnée reçue).
- **Mots de passe** : `password_hash` et `password_verify`, jamais stockés ni journalisés en clair.
- **Aucun secret dans le code versionné** : tout passe par `.env` (jamais commité) ; `.env.example` sans vraie valeur.
- **CSRF** : le framework n'en propose pas. L'API s'authentifie par un jeton envoyé dans l'en-tête `Authorization`,
  pas par un cookie, ce qui écarte ce risque ; à confirmer dans l'ADR sur l'authentification. Si un cookie est
  choisi, une protection CSRF devient obligatoire.

## 3. Qualité et fiabilité

- Noms explicites, style cohérent avec le code existant ; commentaires et textes d'interface en français.
- PHP : PSR-4, PSR-12. JS : modules `import`/`export`. SASS : architecture 7-1, nommage BEM, un partiel par composant.
- Pas de code dupliqué, pas de dépendance inutile, pas d'abstraction prématurée (on généralise au deuxième ou
  troisième usage réel, pas avant).
- Réglages regroupés dans un fichier de constantes, pas de « nombres magiques » éparpillés.
- Gérer les erreurs (chargement, réseau, données manquantes) avec un message clair.
- Libérer ce qui n'est plus utilisé : écouteurs d'événements, minuteries, boucles.
- **Ne jamais désactiver, sauter ou affaiblir une vérification pour la faire passer.** Corriger le code, ou expliquer
  pourquoi la vérification est fausse et la corriger avec accord.
- **Ne jamais affirmer qu'une vérification a réussi sans l'avoir réellement exécutée.** Rapporter les échecs tels quels.
- Ne jamais écrire du code que l'auteur de la PR ne saurait pas expliquer à l'oral.

### Accessibilité (visée dès le départ : RGAA, niveau AA)

- Tout se fait au clavier (plateau : flèches + Entrée), focus toujours visible.
- Chaque élément a un nom clair pour un lecteur d'écran ; les événements de partie sont annoncés (ARIA live).
- Contrastes : 4,5:1 pour le texte, 3:1 pour les éléments graphiques, en thème jour comme en thème nuit.
- Jamais la couleur seule : chaque camp a aussi un motif, chaque héros une icône (voir `docs/identite.md`).

### Conventions du jeu

- Routes API : un fichier par module dans `game/api/routes/`.
- Migrations : un fichier par changement, `AAAAMMJJ_HHMM_description.sql`, **jamais modifiées après fusion**.
- Partie : `waiting → ready → playing ⇄ night → finished` (ou `abandoned`).
- Tour : `draw → action → roll → move → resolve` ; l'expiration du délai (45 s) déclenche l'action automatique.
  **Version classique en cours** : 2 à 4 joueurs, lancée par l'hôte, étapes `roll → move`, 60 s sans action automatique (voir
  `docs/decisions.md`, 13/12/2026 ; à valider en équipe).
- **À trancher en équipe** : le cahier des charges (section 4) fait du Tour Nocturne un indicateur jour/nuit et non un
  état, et nomme les tables `coups` et `parties.version_etat` (ici : `actions` et `games.version`).

## 4. Vérifications et documentation

- Logique pure (règles du jeu, validation) : écrite pour être vérifiable sans serveur, avec des cas d'exemple.
- Ce qu'un programme ne peut pas vérifier (rendu, lecteur d'écran, plusieurs joueurs) : le vérifier dans un vrai
  navigateur quand c'est possible, sinon le dire, et donner à l'utilisateur la procédure pour le tester.
- Après chaque fonctionnalité : mettre à jour `README.md` (si les commandes changent), `PROGRESS.md`,
  `docs/decisions.md` si une décision a été prise, `docs/api.md` si le contrat a changé.
- Le `CHANGELOG.md` d'un framework est tenu par son responsable humain, au moment des tags (`CONTRIBUTING.md`) :
  un agent ne le modifie que si la tâche le demande.

## 5. Coordination entre agents

Les sous-agents sont définis dans `.claude/agents/`. L'agent principal est la session principale : il n'a pas de
fichier d'agent.

### Qui dirige qui

```
            Moi (l'utilisateur)
   décide, valide chaque étape, teste, dit oui au commit
                      │
                      ▼
      Agent principal (toi : chef de projet)
   plan, réservation des fichiers, consignes, intégration,
     vérification finale, compte rendu, commits avec accord
         │                  │                    │
         ▼                  ▼                    ▼
     backend            frontend        verificateur-qualite
   PHP + SQL         JS, HTML, Sass,      lecture seule :
  (framework PHP     CSS (framework JS   relit le travail du
   du projet)          du projet)        backend et du frontend,
                                         lance les vérifications,
                                         classe les problèmes
```

Les sous-agents ne se parlent pas entre eux, ne committent pas et ne lancent pas d'autres agents : tout passe par
l'agent principal.

### Rôles

| Rôle | Mission |
|---|---|
| **Agent principal** (chef de projet / architecte) | Architecture, découpage en tâches, contrat frontend ↔ backend, coordination, intégration, commits, projet toujours exécutable, compte rendu à l'utilisateur |
| **backend** | Écrit le PHP et le SQL : framework PHP, API du jeu, règles, migrations, données de démonstration |
| **frontend** | Écrit le JavaScript, le HTML et le Sass : frameworks JS et SASS, écrans du jeu, accessibilité |
| **verificateur-qualite** | Examine les changements, lance les vérifications, classe les problèmes par gravité, propose des corrections ciblées ; ne modifie aucun fichier |

### Propriété des fichiers

| Fichiers | Propriétaire (seul à modifier) |
|---|---|
| `CLAUDE.md`, `README.md`, `CONTRIBUTING.md`, `PROGRESS.md`, `docs/**` (dont `docs/openapi/`), `.claude/**`, `package.json`, `composer.json`, `phpstan.neon`, `.gitignore`, `.editorconfig`, `.env.example`, `.github/**`, `.githooks/**`, `scripts/**`, `no-code/**` | Agent principal |
| `framework-php/**`, `game/api/**` (sauf migrations déjà fusionnées), `public/index.php` | backend |
| `framework-js/**`, `framework-sass/**`, `game/front/**`, `demo-app/**`, fichiers non générés de `public/` (HTML, polices, images) | frontend |
| `framework-docker/**` | Agent principal (demande de Florian du 13/12/2026 ; prévenir Bach) |
| `docker-compose.yml`, `docker/**`, migrations déjà fusionnées | Personne : jamais modifiés par un agent (Docker = Bach, à la main) |
| `public/build/**` | Jamais modifié à la main : seulement régénéré par la compilation Sass |
| — | verificateur-qualite : lecture seule partout |

### Règle anti-modifications concurrentes

1. **Un fichier = un seul agent à la fois.** Avant de déléguer, l'agent principal inscrit la tâche dans
   `PROGRESS.md` → « Tâches en cours » : agent, objectif, **liste exacte des fichiers réservés**. Il retire la ligne
   après intégration.
2. Un agent ne modifie **que** les fichiers réservés pour sa tâche. S'il en faut un autre, il s'arrête et le signale.
3. **Par défaut, les agents travaillent l'un après l'autre.** Deux agents ne travaillent en parallèle que si leurs
   fichiers réservés sont totalement différents et qu'aucun ne touche au contrat `docs/api.md`.
4. Toute modification du contrat frontend ↔ backend passe par l'agent principal et se fait **avant** les tâches qui
   l'utilisent.
5. Après chaque tâche, l'agent principal compare `git status --short` à la liste réservée ; tout fichier hors liste
   est examiné avant intégration.
6. Les sous-agents ne committent pas et ne lancent pas d'autres agents ; l'agent principal intègre, lance les
   vérifications et committe (après accord de l'utilisateur).

### Chaque tâche confiée précise

Objectif · fichiers réservés · contrat à respecter · critères de réussite · vérifications à lancer.

### Interventions du vérificateur

Le vérificateur examine le résultat :

- à la fin de chaque étape du plan, **avant le commit** ;
- après tout changement du contrat frontend ↔ backend ;
- après toute tâche qui touche plus de 3 fichiers ou modifie du code existant en profondeur ;
- avant une fusion dans `main`.

Verdict **BLOQUANT** (problème critique) : l'étape s'arrête tant qu'il n'est pas corrigé. Les problèmes majeurs sont
corrigés avant l'étape suivante ; les mineurs sont corrigés tout de suite s'ils sont petits, sinon notés dans
`PROGRESS.md` → « Problèmes connus ».

## 6. Manière de travailler

Avant chaque fonctionnalité importante :

1. Inspecter le code existant.
2. Proposer un plan court.
3. Réserver les fichiers dans `PROGRESS.md`.
4. Confier le travail au bon agent (ou le faire soi-même si c'est de la documentation).
5. Faire relire par le vérificateur.
6. Vérifier soi-même (navigateur si possible).
7. Mettre la documentation et `PROGRESS.md` à jour.
8. Fournir un compte rendu clair : ce qui a été fait, ce qui a été vérifié (et comment), ce qui reste, ce que
   l'utilisateur doit tester.

- Implémenter **uniquement** le périmètre convenu. Ne pas réécrire l'application pour corriger un petit problème.
- Ne pas supprimer une fonctionnalité existante sans justification et sans prévenir l'utilisateur.
- Si une consigne est ambiguë ou qu'un élément demandé est introuvable : le dire, ne pas deviner.

## 7. Git

- GitHub Flow (voir `CONTRIBUTING.md`) : `main` protégée, une issue = une branche = une PR, branches nommées
  `<type>/<numéro-issue>-<description>`, fusion en « Squash and merge ».
- Messages en **Conventional Commits, en français** : `type(portée): description`. Portées : `php js sass api front
  db nocode ia docker docs ci demo`. Le hook `.githooks/commit-msg` le vérifie.
- **La description dit clairement ce qui a été fait**, compréhensible par toute l'équipe sans ouvrir le code
  (ex. : `feat(php): met en place le framework PHP`), jamais un titre vague (« modifs », « fix », « wip »). Pour
  parler d'un commit à l'utilisateur, citer ce titre, pas son code (`83419fe`).
- Un commit par étape ou fonctionnalité validée.
- Ajouter les fichiers un par un (chemins explicites), jamais `git add -A` ni `git add .`.
- Ne jamais désactiver la signature des commits ni contourner les hooks (`--no-verify`).
- Ne jamais committer `node_modules/`, `vendor/`, `public/build/`, `.env`, les PDF de cours, ni de fichiers personnels.
- Commit et push seulement avec l'accord de l'utilisateur.

## 8. Environnement Windows (leçons apprises)

- **PowerShell abîme les accents** : ne jamais réécrire un fichier avec `Get-Content` / `Set-Content` /
  `WriteAllText`. Utiliser les outils d'édition de Claude, ou Node.
- Si un outil échoue sur tous les fichiers depuis Git Bash, le lancer depuis PowerShell (et inversement).
- Docker depuis Git Bash : préfixer par `MSYS_NO_PATHCONV=1` et donner le dossier avec `$(pwd -W)`, sinon les chemins
  sont mal convertis. Docker Desktop doit être lancé.
- Quand l'interface change, la vérifier dans un vrai navigateur (Edge) quand c'est possible : console sans erreur,
  clavier, affichage.
- En fin de travail, arrêter les serveurs et conteneurs lancés et vérifier que leurs ports sont libérés.
