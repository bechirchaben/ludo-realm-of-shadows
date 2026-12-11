# Plan des sprints — du sprint 0 à la fin du jeu

> **Le jeu est terminé le 4 janvier 2027.** Le sprint 4 (5 → 19 janvier) ne sert qu'à la livraison :
> documentation des frameworks, dossier, vidéo, soutenance.
>
> Les tâches de chacun, sprint par sprint : [TACHES.md](TACHES.md#les-sprints-de-chacun).
> Sur GitHub : un jalon (*milestone*) et un label `sprint N` par sprint ; sur le tableau, filtrez `assignee:@me`.

## Calendrier

| Sprint | Dates | Objectif | Démonstration de fin de sprint |
|---|---|---|---|
| **0** — cadrage et conception | 7 → 13 déc. | Savoir exactement quoi construire | Règles tranchées, `docker compose up` qui démarre, MCD, OpenAPI, maquettes basse fidélité |
| **1** — frameworks v0.1.0 | 14 → 20 déc. | Les 3 frameworks utilisables | Chacun présente le framework d'**un autre** membre ; tags `*-v0.1.0` |
| **2** — tranche verticale jouable | 21 → 27 déc. | Une partie à 3 de bout en bout | 3 joueurs sur 3 navigateurs : inscription → salon → déplacements synchronisés |
| **3** — jeu complet | 28 déc. → 4 janv. | **Fin du jeu** : toutes les règles et tous les écrans | Partie complète avec capacités, cartes, nuit, chat, rejeu ; tags `*-v0.2.0` |
| **4** — livraison | 5 → 19 janv. | Rendre | Tags `*-v1.0.0`, dossier PDF, vidéo, support de soutenance |

Noël (24-25 déc.) et le jour de l'an (31 déc.-1er janv.) tombent dans les sprints 2 et 3 :
prévenez l'équipe à l'avance de vos jours d'absence et avancez en conséquence.

## Sprint 0 — cadrage et conception (7 → 13 déc.)

| Qui | Objectif du sprint |
|---|---|
| @bechirchaben | Règles du jeu tranchées, Docker Compose lancé en une commande, MCD/MLD, ADR back, dépôt prêt |
| @OTCHO00 | Machines à états de la partie et du tour, contrat OpenAPI (≥ 15 routes), ADR front |
| @Florian-lu | Identité du studio, 15 user stories + 3 parcours, ADR SASS/no code, maquettes basse fidélité |

**Dépendance clé** : le contrat OpenAPI et le MCD doivent être fusionnés **avant le 14 déc.**, car les sprints 1 et 2 s'appuient dessus.

## Sprint 1 — frameworks v0.1.0 (14 → 20 déc.)

| Qui | Objectif du sprint |
|---|---|
| @bechirchaben | framework-php : noyau, routeur, conteneur, PDO + migrations → tag `php-v0.1.0` ; CLAUDE.md |
| @OTCHO00 | framework-js : DOM virtuel, store, routeur, client HTTP → tag `js-v0.1.0` |
| @Florian-lu | framework-sass : fondations + 4 composants → tag `sass-v0.1.0` ; maquettes haute fidélité ; cahier de tests |

**Dépendances** : les migrations PHP (Bach) sont nécessaires aux données de démo (Florian, sprint 2).
Fin de sprint : revue + rétrospective du sprint 1 (issue dédiée).

## Sprint 2 — tranche verticale jouable (21 → 27 déc.)

| Qui | Objectif du sprint |
|---|---|
| @bechirchaben | API auth, salon, dé + déplacements + verrouillage optimiste ; webhooks HMAC ; CLAUDE.md |
| @OTCHO00 | État filtré de l'API ; écrans connexion, salon, partie ; demo-app (< 300 lignes) |
| @Florian-lu | Plateau SVG accessible, styles des écrans, données de démo (50 joueurs / 1 000 parties), outil Airtable |

**Dépendances** : OTCHO00 code ses écrans contre le contrat OpenAPI sans attendre l'API réelle ;
les webhooks (Bach) doivent être prêts pour le n8n de Florian au sprint 3.
Fin de sprint : recette à 3 navigateurs + revue et rétrospective du sprint 2.

## Sprint 3 — jeu complet, fin du jeu (28 déc. → 4 janv.)

| Qui | Objectif du sprint |
|---|---|
| @bechirchaben | Capacités des 4 personnages, cartes Jour/Nuit + pièges, minuteur 45 s / abandon / égalité ; EXPLAIN ANALYZE ; 15 cas de tests API → `php-v0.2.0` |
| @OTCHO00 | Tour Nocturne, interface cartes/capacités/minuteur, chat, modération IA ; 15 cas de tests front → `js-v0.2.0` |
| @Florian-lu | Fin de partie + rejeu, n8n (signalements, récapitulatif), audit RGAA ; 15 cas de tests no code → `sass-v0.2.0` |

**C'est le sprint le plus chargé.** Les bonus (middlewares PHP, joueur virtuel IA, mode spectateur)
ne se font que si tout le reste est fini : on les sacrifie en premier.
**Le 4 janvier au soir, le jeu est gelé** : seules les corrections de bugs sont acceptées ensuite.

## Sprint 4 — livraison (5 → 19 janv.)

| Qui | Objectif du sprint |
|---|---|
| @bechirchaben | Documentation + tag `php-v1.0.0`, assemblage du dossier, note de positionnement |
| @OTCHO00 | Documentation + tag `js-v1.0.0`, vidéo de démonstration, rapport qualité |
| @Florian-lu | Documentation + tag `sass-v1.0.0`, documentation utilisateur, rapport qualité/accessibilité |

Tous : dossier de conception, support de soutenance, vérification finale des livrables le 19 janvier.

## Tout au long du projet

- Journal de contribution chaque vendredi (`docs/journaux/<pseudo>.md`).
- Journal des sessions d'assistant IA (au moins 5).
- Point quotidien écrit sur le groupe (5 min).
