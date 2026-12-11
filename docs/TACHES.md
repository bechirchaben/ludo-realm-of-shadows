# Répartition des tâches

> Généré depuis `scripts/tasks.json` (`python3 scripts/setup-github.py --docs-only`).
> La source de vérité pendant le projet, ce sont **les issues GitHub** et le tableau GitHub Projects.

## Zones de responsabilité

| Membre | Zone principale | Tâches croisées (pour savoir tout expliquer) |
|---|---|---|
| @bechirchaben (Bach) | framework-php, game/api, base de données, Docker, webhooks | relecture de framework-js, assemblage du dossier |
| @OTCHO00 | framework-js, écrans du jeu, OpenAPI, IA, demo-app | état filtré de l'API, Tour Nocturne, chat côté API |
| @Florian-lu | framework-sass, maquettes, plateau SVG, no code, accessibilité | données de démo (PHP/SQL), écran de rejeu (JS) |

## Charge par personne

| Membre | Tâches individuelles | Tâches partagées |
|---|---|---|
| @bechirchaben | 26 | 7 |
| @OTCHO00 | 23 | 8 |
| @Florian-lu | 22 | 8 |

## Les sprints de chacun

> Objectifs et démonstrations de fin de sprint : voir [SPRINTS.md](SPRINTS.md).

### @bechirchaben

| Sprint | Tâches |
|---|---|
| Sprint 0 — cadrage et conception | Corriger les règles du jeu (8 points du tableau)<br>Initialiser le dépôt, protéger main et créer le tableau GitHub Projects<br>Docker Compose : PHP 8.3, PostgreSQL, n8n — lancement en une commande<br>MCD, MLD et dictionnaire des données (12 tables)<br>ADR : base de données, authentification, conteneur |
| Sprint 1 — frameworks v0.1.0 | framework-php : point d'entrée unique, Request/Response, exceptions, .env<br>framework-php : routeur (paramètres dynamiques, méthodes HTTP)<br>framework-php : conteneur d'injection (Reflection)<br>framework-php : PDO, constructeur de requêtes et migrations<br>Publier php-v0.1.0 (tag + CHANGELOG)<br>Revue et rétrospective du sprint 1 _(partagée)_<br>Mettre à jour CLAUDE.md (sprint 1) |
| Sprint 2 — tranche verticale jouable | API : inscription, connexion et jeton à durée limitée<br>API : salon, création de partie, invitations, salle d'attente<br>API : dé serveur, déplacements, historique des actions, verrouillage optimiste<br>Recette de la tranche verticale : partie sur 3 navigateurs _(partagée)_<br>Revue et rétrospective du sprint 2 _(partagée)_<br>Mettre à jour CLAUDE.md (sprint 2)<br>Webhooks HMAC (3 événements) et routes d'administration |
| Sprint 3 — jeu complet (fin du jeu) | Règles : capacités des 4 personnages<br>Règles : cartes Jour/Nuit, pièges, paquet vide<br>Minuteur 45 s, action automatique, déconnexion, abandon, égalité<br>Publier php-v0.2.0 (tag + CHANGELOG)<br>Middlewares et répartiteur d'événements PHP (bonus 1) _(should)_<br>Optimisation SQL : EXPLAIN ANALYZE avant/après<br>Cas de tests — API et règles (15 cas) |
| Sprint 4 — livraison | framework-php v1.0.0 : documentation + tag<br>Dossier de conception et de développement (PDF, 25–40 pages) _(partagée)_<br>Support de soutenance _(partagée)_<br>Note de positionnement individuelle — @bechirchaben<br>Vérification finale des livrables du 19 janvier _(partagée)_ |

### @OTCHO00

| Sprint | Tâches |
|---|---|
| Sprint 0 — cadrage et conception | Machines à états de la partie et du tour<br>Contrat OpenAPI (au moins 15 points d'accès)<br>ADR : synchronisation et DOM virtuel |
| Sprint 1 — frameworks v0.1.0 | framework-js : composants et DOM virtuel avec comparaison<br>framework-js : store et routeur History<br>framework-js : client HTTP (Promises) et type_checker<br>Publier js-v0.1.0 (tag + CHANGELOG)<br>Revue et rétrospective du sprint 1 _(partagée)_ |
| Sprint 2 — tranche verticale jouable | API : état de partie filtré (GET /games/{id}/state?since=)<br>Écrans inscription et connexion<br>Écrans salon et salle d'attente (interrogation toutes les 4 s)<br>Écran de partie : déplacements et synchronisation (1 s)<br>Recette de la tranche verticale : partie sur 3 navigateurs _(partagée)_<br>Revue et rétrospective du sprint 2 _(partagée)_<br>Mini-application de généricité (demo-app, < 300 lignes) |
| Sprint 3 — jeu complet (fin du jeu) | Tour Nocturne simplifié<br>Interface : main de cartes, capacités, minuteur<br>Chat de partie (API + interface)<br>Publier js-v0.2.0 (tag + CHANGELOG)<br>Modération IA du chat (Mistral) avec repli local<br>Joueur virtuel IA (bonus 2) _(could)_<br>Cas de tests — front et frameworks (15 cas) + 5 scénarios de recette |
| Sprint 4 — livraison | framework-js v1.0.0 : documentation + tag<br>Dossier de conception et de développement (PDF, 25–40 pages) _(partagée)_<br>Rapport qualité et accessibilité _(partagée)_<br>Vidéo de démonstration (3 min)<br>Support de soutenance _(partagée)_<br>Note de positionnement individuelle — @OTCHO00<br>Vérification finale des livrables du 19 janvier _(partagée)_ |

### @Florian-lu

| Sprint | Tâches |
|---|---|
| Sprint 0 — cadrage et conception | Fixer l'identité du studio (nom, public, durée d'une partie)<br>15 user stories priorisées (MoSCoW) et 3 parcours visualisés<br>ADR : SASS (7-1, BEM) et no code (n8n vs Make)<br>Maquettes basse fidélité des 6 écrans |
| Sprint 1 — frameworks v0.1.0 | framework-sass : tokens, mixins, fonctions, grille<br>framework-sass : premiers composants (bouton, carte, formulaire, modale)<br>Maquettes haute fidélité (6 écrans, mobile et ordinateur)<br>Publier sass-v0.1.0 (tag + CHANGELOG)<br>Revue et rétrospective du sprint 1 _(partagée)_<br>Mettre en place le cahier de tests et le tableau des anomalies |
| Sprint 2 — tranche verticale jouable | Composant visuel du plateau et des pions (SVG accessible)<br>Styles des écrans de la tranche verticale<br>Recette de la tranche verticale : partie sur 3 navigateurs _(partagée)_<br>Données de démonstration : 50 joueurs et 1 000 parties<br>Revue et rétrospective du sprint 2 _(partagée)_<br>Outil de modération Airtable et note d'amélioration |
| Sprint 3 — jeu complet (fin du jeu) | Écran de fin de partie et rejeu pas à pas<br>Publier sass-v0.2.0 (tag + CHANGELOG)<br>n8n : signalements → masquage + alerte ; récapitulatif hebdomadaire<br>Audit RGAA (NVDA), régions ARIA live, jeu au clavier<br>Cas de tests — no code et accessibilité (15 cas) |
| Sprint 4 — livraison | framework-sass v1.0.0 : documentation + tag<br>Documentation utilisateur (2 formats) et support d'accompagnement (10 min)<br>Dossier de conception et de développement (PDF, 25–40 pages) _(partagée)_<br>Rapport qualité et accessibilité _(partagée)_<br>Support de soutenance _(partagée)_<br>Note de positionnement individuelle — @Florian-lu<br>Vérification finale des livrables du 19 janvier _(partagée)_ |

## Sprint 0 — cadrage et conception (7 → 13 déc.)

| Tâche | Qui | Priorité | Branche |
|---|---|---|---|
| Corriger les règles du jeu (8 points du tableau) | @bechirchaben | must | `docs/regles-du-jeu` |
| Fixer l'identité du studio (nom, public, durée d'une partie) | @Florian-lu | must | `docs/identite-studio` |
| Initialiser le dépôt, protéger main et créer le tableau GitHub Projects | @bechirchaben | must | `chore/setup-depot` |
| Docker Compose : PHP 8.3, PostgreSQL, n8n — lancement en une commande | @bechirchaben | must | `chore/docker-compose` |
| Machines à états de la partie et du tour | @OTCHO00 | must | `docs/machines-etats` |
| 15 user stories priorisées (MoSCoW) et 3 parcours visualisés | @Florian-lu | must | `docs/user-stories` |
| MCD, MLD et dictionnaire des données (12 tables) | @bechirchaben | must | `docs/modele-donnees` |
| Contrat OpenAPI (au moins 15 points d'accès) | @OTCHO00 | must | `docs/openapi` |
| ADR : base de données, authentification, conteneur | @bechirchaben | must | `docs/adr-back` |
| ADR : synchronisation et DOM virtuel | @OTCHO00 | must | `docs/adr-front` |
| ADR : SASS (7-1, BEM) et no code (n8n vs Make) | @Florian-lu | must | `docs/adr-sass-nocode` |
| Maquettes basse fidélité des 6 écrans | @Florian-lu | must | `docs/wireframes` |

## Sprint 1 — frameworks v0.1.0 (14 → 20 déc.)

| Tâche | Qui | Priorité | Branche |
|---|---|---|---|
| framework-php : point d'entrée unique, Request/Response, exceptions, .env | @bechirchaben | must | `feat/php-noyau` |
| framework-php : routeur (paramètres dynamiques, méthodes HTTP) | @bechirchaben | must | `feat/php-routeur` |
| framework-php : conteneur d'injection (Reflection) | @bechirchaben | must | `feat/php-conteneur` |
| framework-php : PDO, constructeur de requêtes et migrations | @bechirchaben | must | `feat/php-bdd` |
| framework-js : composants et DOM virtuel avec comparaison | @OTCHO00 | must | `feat/js-vdom` |
| framework-js : store et routeur History | @OTCHO00 | must | `feat/js-store-routeur` |
| framework-js : client HTTP (Promises) et type_checker | @OTCHO00 | must | `feat/js-http` |
| framework-sass : tokens, mixins, fonctions, grille | @Florian-lu | must | `feat/sass-fondations` |
| framework-sass : premiers composants (bouton, carte, formulaire, modale) | @Florian-lu | must | `feat/sass-composants` |
| Maquettes haute fidélité (6 écrans, mobile et ordinateur) | @Florian-lu | must | `docs/maquettes-hf` |
| Publier php-v0.1.0 (tag + CHANGELOG) | @bechirchaben | must | `chore/php-v0.1.0` |
| Publier js-v0.1.0 (tag + CHANGELOG) | @OTCHO00 | must | `chore/js-v0.1.0` |
| Publier sass-v0.1.0 (tag + CHANGELOG) | @Florian-lu | must | `chore/sass-v0.1.0` |
| Revue et rétrospective du sprint 1 | @bechirchaben, @OTCHO00, @Florian-lu | must | — |
| Mettre à jour CLAUDE.md (sprint 1) | @bechirchaben | must | `docs/claude-md-s1` |
| Mettre en place le cahier de tests et le tableau des anomalies | @Florian-lu | must | `docs/cahier-tests` |

## Sprint 2 — tranche verticale jouable (21 → 27 déc.)

| Tâche | Qui | Priorité | Branche |
|---|---|---|---|
| API : inscription, connexion et jeton à durée limitée | @bechirchaben | must | `feat/api-auth` |
| API : salon, création de partie, invitations, salle d'attente | @bechirchaben | must | `feat/api-salon` |
| API : dé serveur, déplacements, historique des actions, verrouillage optimiste | @bechirchaben | must | `feat/api-deplacements` |
| API : état de partie filtré (GET /games/{id}/state?since=) | @OTCHO00 | must | `feat/api-etat` |
| Écrans inscription et connexion | @OTCHO00 | must | `feat/front-auth` |
| Écrans salon et salle d'attente (interrogation toutes les 4 s) | @OTCHO00 | must | `feat/front-salon` |
| Écran de partie : déplacements et synchronisation (1 s) | @OTCHO00 | must | `feat/front-partie` |
| Composant visuel du plateau et des pions (SVG accessible) | @Florian-lu | must | `feat/front-plateau` |
| Styles des écrans de la tranche verticale | @Florian-lu | must | `feat/styles-tranche` |
| Recette de la tranche verticale : partie sur 3 navigateurs | @bechirchaben, @OTCHO00, @Florian-lu | must | — |
| Données de démonstration : 50 joueurs et 1 000 parties | @Florian-lu | must | `feat/seed-demo` |
| Revue et rétrospective du sprint 2 | @bechirchaben, @OTCHO00, @Florian-lu | must | — |
| Mettre à jour CLAUDE.md (sprint 2) | @bechirchaben | must | `docs/claude-md-s2` |
| Webhooks HMAC (3 événements) et routes d'administration | @bechirchaben | must | `feat/api-webhooks` |
| Mini-application de généricité (demo-app, < 300 lignes) | @OTCHO00 | must | `feat/demo-app` |
| Outil de modération Airtable et note d'amélioration | @Florian-lu | must | `feat/airtable` |

## Sprint 3 — jeu complet (fin du jeu) (28 déc. → 4 janv.)

| Tâche | Qui | Priorité | Branche |
|---|---|---|---|
| Règles : capacités des 4 personnages | @bechirchaben | must | `feat/api-capacites` |
| Règles : cartes Jour/Nuit, pièges, paquet vide | @bechirchaben | must | `feat/api-cartes` |
| Minuteur 45 s, action automatique, déconnexion, abandon, égalité | @bechirchaben | must | `feat/api-minuteur` |
| Tour Nocturne simplifié | @OTCHO00 | must | `feat/api-nuit` |
| Interface : main de cartes, capacités, minuteur | @OTCHO00 | must | `feat/front-cartes` |
| Chat de partie (API + interface) | @OTCHO00 | must | `feat/chat` |
| Écran de fin de partie et rejeu pas à pas | @Florian-lu | must | `feat/front-rejeu` |
| Publier php-v0.2.0 (tag + CHANGELOG) | @bechirchaben | must | `chore/php-v0.2.0` |
| Publier js-v0.2.0 (tag + CHANGELOG) | @OTCHO00 | must | `chore/js-v0.2.0` |
| Publier sass-v0.2.0 (tag + CHANGELOG) | @Florian-lu | must | `chore/sass-v0.2.0` |
| Middlewares et répartiteur d'événements PHP (bonus 1) | @bechirchaben | should | `feat/php-middlewares` |
| Optimisation SQL : EXPLAIN ANALYZE avant/après | @bechirchaben | must | `perf/sql-index` |
| Modération IA du chat (Mistral) avec repli local | @OTCHO00 | must | `feat/ia-moderation` |
| Joueur virtuel IA (bonus 2) | @OTCHO00 | could | `feat/joueur-virtuel` |
| n8n : signalements → masquage + alerte ; récapitulatif hebdomadaire | @Florian-lu | must | `feat/n8n` |
| Audit RGAA (NVDA), régions ARIA live, jeu au clavier | @Florian-lu | must | `test/audit-rgaa` |
| Cas de tests — API et règles (15 cas) | @bechirchaben | must | `test/cas-api` |
| Cas de tests — front et frameworks (15 cas) + 5 scénarios de recette | @OTCHO00 | must | `test/cas-front` |
| Cas de tests — no code et accessibilité (15 cas) | @Florian-lu | must | `test/cas-nocode` |
| Mode spectateur avec délai (bonus 3) | _libre_ | could | `feat/spectateur` |

## Sprint 4 — livraison (5 → 19 janv.)

| Tâche | Qui | Priorité | Branche |
|---|---|---|---|
| framework-php v1.0.0 : documentation + tag | @bechirchaben | must | `docs/php-v1` |
| framework-js v1.0.0 : documentation + tag | @OTCHO00 | must | `docs/js-v1` |
| framework-sass v1.0.0 : documentation + tag | @Florian-lu | must | `docs/sass-v1` |
| Documentation utilisateur (2 formats) et support d'accompagnement (10 min) | @Florian-lu | must | `docs/doc-utilisateur` |
| Dossier de conception et de développement (PDF, 25–40 pages) | @bechirchaben, @OTCHO00, @Florian-lu | must | `docs/dossier` |
| Rapport qualité et accessibilité | @OTCHO00, @Florian-lu | must | `docs/rapport-qualite` |
| Vidéo de démonstration (3 min) | @OTCHO00 | must | — |
| Support de soutenance | @bechirchaben, @OTCHO00, @Florian-lu | must | — |
| Note de positionnement individuelle — @bechirchaben | @bechirchaben | must | — |
| Note de positionnement individuelle — @OTCHO00 | @OTCHO00 | must | — |
| Note de positionnement individuelle — @Florian-lu | @Florian-lu | must | — |
| Vérification finale des livrables du 19 janvier | @bechirchaben, @OTCHO00, @Florian-lu | must | — |

## Tout au long du projet

| Tâche | Qui | Priorité | Branche |
|---|---|---|---|
| Journal de contribution hebdomadaire — @bechirchaben | @bechirchaben | must | — |
| Journal de contribution hebdomadaire — @OTCHO00 | @OTCHO00 | must | — |
| Journal de contribution hebdomadaire — @Florian-lu | @Florian-lu | must | — |
| Journal des sessions d'assistant IA (au moins 5) | @bechirchaben, @OTCHO00, @Florian-lu | must | — |
