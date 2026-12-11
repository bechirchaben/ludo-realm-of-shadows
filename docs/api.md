# Contrat entre le frontend et le backend

> **Première version, reprise du cahier des charges de l'équipe (section 8 ; PDF « Cahier des charges — Ludo Realm of
> Shadows », pas encore versionné dans le dépôt), à valider par Bach.** C'est la référence commune :
> le frontend (`game/front/`) et le backend (`game/api/`) ne partagent aucun fichier de code, seulement ce contrat.
> Tout changement passe par l'agent principal **avant** le code qui l'utilise. Le fichier OpenAPI 3
> (`docs/openapi/`) sera écrit à partir de ce document.

## Règles générales

- Toutes les routes sont préfixées par `/api` et échangent du **JSON** (`Content-Type: application/json`).
- Authentification : jeton reçu à la connexion, renvoyé dans l'en-tête `Authorization: Bearer <jeton>` (à confirmer
  dans l'ADR sur l'authentification). L'identité du joueur vient **toujours** du jeton, jamais du corps de la requête.
- Routes d'administration : clé dédiée (`ADMIN_API_KEY`), utilisée seulement par les outils no code.
- Le serveur est l'arbitre : le client ne fait que proposer, le serveur valide ou refuse.
- Chaque réponse d'état de partie porte la `version` de l'état ; une action envoie la version qu'elle connaît.

## Format d'erreur unique

```json
{ "error": { "code": "ILLEGAL_MOVE", "message": "Ce héros ne peut pas franchir un blocage.", "details": {} } }
```

| Code HTTP | Quand |
|---|---|
| 401 | Jeton absent, invalide ou expiré |
| 403 | Action interdite (pas son tour, pas l'hôte) |
| 404 | Ressource introuvable |
| 409 | Conflit : pseudo pris, partie pleine, version de l'état périmée |
| 422 | Donnée invalide ou coup illégal |
| 429 | Trop de requêtes (chat) |

## Comptes

| Méthode | Route | Rôle | Codes HTTP |
|---|---|---|---|
| POST | `/auth/register` | Créer un compte | 201, 409 pseudo pris, 422 |
| POST | `/auth/login` | Se connecter, recevoir un jeton | 200, 401, 422 |
| POST | `/auth/logout` | Invalider le jeton | 204 |
| GET | `/me` | Mon profil et mes statistiques | 200, 401 |
| PATCH | `/me` | Modifier pseudo ou avatar | 200, 422 |
| DELETE | `/me` | Supprimer mon compte (RGPD) | 204 |

## Parties

| Méthode | Route | Rôle | Codes HTTP |
|---|---|---|---|
| GET | `/games?status=waiting` | Liste des parties ouvertes (salon) | 200 |
| POST | `/games` | Créer une partie publique ou privée | 201, 422 |
| POST | `/games/join` | Rejoindre par code (6 caractères) | 200, 404, 409 pleine |
| POST | `/games/{id}/ready` | Se déclarer prêt | 200 |
| POST | `/games/{id}/start` | Lancer la partie (hôte) | 200, 403, 409 |
| POST | `/games/{id}/leave` | Quitter / abandonner | 204 |
| GET | `/games/{id}/state?since={version}` | Synchronisation de l'état | 200, 304 |
| POST | `/games/{id}/actions` | Envoyer une action (pioche, carte, capacité, lancer, déplacement) | 200, 403 pas son tour, 409 version, 422 illégal |
| GET | `/games/{id}/moves` | Coups possibles du joueur actif | 200 |
| GET | `/games/{id}/replay` | Historique pour le rejeu | 200, 404 |
| GET / POST | `/games/{id}/messages` | Lire / envoyer dans le chat (1 à 200 caractères) | 200, 201, 429 |
| GET | `/leaderboard` | Classement général | 200 |

## Administration (outils no code)

| Méthode | Route | Rôle |
|---|---|---|
| GET | `/admin/reports` | Messages signalés |
| PATCH | `/admin/messages/{id}` | Masquer ou rétablir un message |
| GET | `/admin/stats` | Statistiques |

## À préciser (avec Bach, avant de coder chaque route)

- Le corps JSON exact de chaque requête et de chaque réponse (noms des champs).
- Le contenu de la vue filtrée de l'état (mains adverses = nombre de cartes). **Pendant le Tour Nocturne** (version
  proposée par Florian le 11/12/2026, à valider en équipe) : la vue d'un joueur ne contient **que ses propres
  personnages** ; les positions des pions adverses et des pièges ne sont **jamais envoyées** (sinon visibles dans
  les outils du navigateur). L'état indique la phase (`day` / `night`) et le nombre de tours de nuit restants.
- Le mode de synchronisation (ADR sur la synchronisation) : interrogation régulière de `/state?since=` ou autre. Si
  rien n'a changé, un `200 { "changed": false }` ou un `204` est plus simple à gérer avec `fetch` qu'un `304`.

## Manquant par rapport au sujet (à ajouter avec Bach)

- **Signaler un message** du chat (nécessaire pour « masqué après 3 signalements »).
- **Exporter mes données** (RGPD : export et suppression du compte).
- **Historique de mes parties** (profil) et **revanche** en fin de partie.
