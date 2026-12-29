# Architecture

## Vue d'ensemble

Ludo: Realm of Shadows est un jeu de plateau en ligne pour 2 à 4 joueurs, tour par tour. Le navigateur affiche le
jeu ; le serveur PHP applique toutes les règles et enregistre chaque coup dans PostgreSQL, ce qui permet de rejouer
une partie terminée. Des outils no code (n8n) reçoivent des webhooks signés pour la modération.

```
 Navigateur (game/front)                Serveur (game/api)                 Base
 JS + framework-js        ── HTTP ──►   PHP + framework-php      ──SQL──►  PostgreSQL
 Sass + framework-sass    ◄── JSON ──   règles, validation,
                                        dé tiré ici                ──webhook──► n8n (no code)
```

Tout se lance avec Docker Compose (`framework-docker/`). Le contrat entre le navigateur et le serveur
est dans `docs/api.md`.

## Modules

| Dossier | Responsabilité (une phrase) |
|---|---|
| `framework-php/` | Outils serveur génériques : routeur, requête/réponse, conteneur, middlewares, événements, accès aux données (constructeur de requêtes, migrations), CLI |
| `framework-js/` | Outils navigateur génériques : composants, DOM virtuel, routeur, client HTTP, vérification de types |
| `framework-sass/` | Outils de style génériques : variables, thèmes clair/sombre, mixins, grille, composants, guide de style |
| `game/api/` | API du jeu : routes, contrôleurs, règles, migrations et données SQL |
| `game/front/` | Écrans du jeu : JS dans `src/`, styles dans `styles/` (compilés vers `public/build/app.css`) |
| `framework-docker/` | Lancement : Nginx, PHP, PostgreSQL, compilation Sass, migrations |
| `demo-app/` | Mini-application de moins de 300 lignes qui prouve que les frameworks sont génériques |
| `no-code/` | Exports des scénarios n8n |
| `docs/` | Dossier, ADR, contrat d'API, OpenAPI, charte, journaux |

## Comment l'écran du jeu fonctionne (`game/front/src/`)

Tout l'écran est fait de composants du framework JS. Un composant dit ce qui doit être affiché pour des données ; le framework
modifie dans la page seulement ce qui a changé. Les informations circulent dans un seul sens :

```
 serveur ─► gameSync ─► eventPlayer ─► gameView ─┐
            (demande     (joue les      (déroulé) ├─► STORE ─► composants ─► page
             l'état)      événements)             │  (état partagé,    │
 clic du joueur ─► actions ─► turnControls ───────┘   un par partie)   │
       ▲                                                               │
       └───────────────────────────────────────────────────────────────┘
```

- Un panneau ne modifie jamais un autre panneau : il appelle une action, l'action écrit dans le store (`game/gameStore.js`), et
  chaque composant concerné se redessine.
- Le store contient des **états** (la partie, le dé, le journal) et des **demandes** faites une seule fois (place le focus ici, fais
  glisser ce personnage, annonce cette phrase).
- **Glissement d'un personnage** : on note où il est à l'écran, on change sa case, puis on l'anime depuis l'ancienne position.

| Dossier | Contenu |
|---|---|
| `ui/` | `app.js` choisit l'écran (accueil ou partie), `gameScreen.js` relie tout ce qui fait une partie, annonces, messages |
| `api/` | Demandes au serveur avec le client HTTP du framework, contrôle des réponses, erreurs, session de l'onglet |
| `game/` | Synchronisation, file d'événements, store, commandes du joueur, phrases, quitter |
| `board/` | Plateau : calcul des cases et des trajets, places des personnages, clavier, glissements |
| `dice/`, `turn/`, `players/`, `journal/` | Un panneau chacun |
| `cards/` | Main du joueur, cartes du jour, fenêtre des attaques reçues, aide des cartes |
| `powers/` | Tuiles des pouvoirs des héros, recharge, choix de la cible |
| `traps/` | Pose d'un piège, marques sur le plateau, animation quand on tombe dedans |
| `night/` | Tour Nocturne : bandeau, compteur jour/nuit, aide de la nuit |
| `steal/` | Fenêtre du Vol quand la main est pleine |
| `lobby/` | Accueil, formulaires, salle d'attente |
| `config/`, `utils/` | Réglages, petits outils |

Les modules de calcul ne connaissent pas la page : ils sont vérifiés par les fichiers `*.check.js` (`npm test`).

## Plan par étapes

Chaque étape se termine par : vérifications passées, relecture du vérificateur, essai par l'utilisateur, commit.
Les numéros US01 à US20 sont les user stories du cahier des charges de l'équipe (section 5).
Échéances : fin du sprint 1 le 20 décembre 2026, fin du sprint 2 le 3 janvier 2027, rendu le 19 janvier 2027.

| # | Étape | Critères de validation |
|---|---|---|
| 0 | Mise en place (méthode, agents, documents) | `CLAUDE.md` rempli, 3 agents reconnus, documents à jour |
| 1 | Frameworks fournis dans le dépôt | PHP, JS et SASS copiés tels quels (un commit « version d'origine » chacun) |
| 2 | Lancement Docker (Bach) | Une commande (`framework-docker/`) démarre PHP, PostgreSQL, n8n et le front ; page d'accueil sur http://localhost:8080 |
| 3 | Framework SASS v0.1.0 + charte | Grille, mixins, composants génériques, guide de style ; styles du jeu en Clair de lune ; compilation sans erreur |
| 4 | Frameworks PHP et JS v0.1.0 | PHP : accès PostgreSQL en requêtes préparées, validation ; JS : client HTTP ; `php -l` et `node --check` OK |
| 5 | Comptes (US01, US02) | Inscription, connexion, déconnexion de bout en bout, erreurs affichées sous chaque champ |
| 6 | Salon et salle d'attente (US03 à US06) | Créer, rejoindre par code, se déclarer prêt, lancer à 2, 3 ou 4 joueurs (hôte) |
| 7 | Partie : tour, dé, déplacement, capture (US07, US08, US11) | Dé tiré par le serveur, coups illégaux refusés (422), conflit de version refusé (409), minuteur 45 s |
| 8 | Cartes, capacités, Tour Nocturne (US09, US10) | Règles tranchées par l'équipe appliquées côté serveur |
| 9 | Fin de partie, rejeu, classement, profil (US13, US14, US19) | Rejeu reconstruit depuis l'historique des coups |
| 10 | Chat, modération no code, IA (US15, US18) | Message masqué après 3 signalements, webhook signé |
| 11 | Accessibilité et finitions (US16, US17), demo-app | Jeu complet au clavier, annonces ARIA live, contrastes vérifiés |
