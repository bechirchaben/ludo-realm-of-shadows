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
| 409 | Conflit : pseudo pris, partie pleine, partie pas en cours, version de l'état périmée |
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
| POST | `/games/{id}/actions` | Envoyer une action (pioche, carte, capacité, lancer, déplacement) | 200, 401, 404, 403 pas son tour, 409 version ou partie pas en cours, 422 |
| GET | `/games/{id}/moves` | Coups possibles du joueur actif | 200 |
| GET | `/games/{id}/replay` | Historique pour le rejeu | 200, 404 |
| GET / POST | `/games/{id}/messages` | Lire / envoyer dans le chat (1 à 200 caractères) | 200, 201, 429 |
| GET | `/leaderboard` | Classement général | 200 |

## Action « lancer le dé » (détaillée)

> Proposition du 12/12/2026, à valider par Bach avant de coder le serveur. Convention proposée pour les noms de
> champs JSON : `camelCase`.

Le lancer passe par la route des actions. **Le navigateur ne choisit jamais la valeur** : il demande un lancer, le
serveur tire le nombre (`random_int(1, 6)`, générateur sûr de PHP), l'enregistre dans `actions` (rejeu) et le
renvoie.

**Étapes du tour** (liste fermée des valeurs de `step`) : `draw → action → roll → move → resolve`.
Le lancer est accepté quand `step` vaut **`action`** (l'action est facultative : lancer revient à la passer) ou
**`roll`**. À toute autre étape : 422 `WRONG_STEP`.

**Requête**

```http
POST /api/games/{id}/actions
Authorization: Bearer <jeton>
Content-Type: application/json

{ "type": "roll", "version": 41 }
```

- Le corps doit être un objet JSON.
- `type` : `"roll"` (obligatoire).
- `version` : la version de l'état connue par le navigateur (obligatoire, **nombre entier JSON** ≥ 0 ; `"41"` ou
  `41.5` sont refusés).
- Tout autre champ (par exemple une valeur de dé) est **refusé** avec une erreur 422 `INVALID_ACTION`.

**Réponse 200**

```json
{
  "roll": {
    "face": 6,
    "extraRoll": true,
    "sixesInARow": 1,
    "turnCancelled": false,
    "noMovePossible": false
  },
  "version": 42,
  "step": "move",
  "activePlayerId": 7
}
```

| Champ | Sens |
|---|---|
| `roll.face` | Face obtenue, entier de 1 à 6 (ce que le dé affiche) |
| `roll.extraRoll` | `true` si le même joueur relancera (un 6 qui n'annule pas le tour) |
| `roll.sixesInARow` | Nombre de 6 consécutifs dans ce tour, ce lancer compris : 0 si la face n'est pas un 6, sinon 1 à 3 |
| `roll.turnCancelled` | `true` au troisième 6 consécutif : le tour est annulé |
| `roll.noMovePossible` | `true` si aucun personnage ne peut bouger avec cette face (par exemple tous en base sans 6) ; toujours `false` quand `turnCancelled` vaut `true` |
| `version` | Nouvelle version de l'état |
| `step` | Étape suivante (voir ci-dessous) |
| `activePlayerId` | Joueur qui a la main après ce lancer : identifiant du compte (`users.id`, entier ≥ 1), le même que dans `/state` |

**Étape suivante**

| Cas | `step` | `activePlayerId` |
|---|---|---|
| Cas normal | `move` | le même joueur |
| `noMovePossible` et `extraRoll` | `roll` | le même joueur |
| `noMovePossible` sans `extraRoll` | `draw` | le joueur suivant |
| `turnCancelled` (alors `extraRoll: false`, `sixesInARow: 3`) | `draw` | le joueur suivant |

Après le déplacement qui suit un lancer avec `extraRoll: true`, le même joueur revient directement à l'étape `roll`
(sans repasser par `draw` ni `action`). Le déplacement est une autre action (`"type": "move"`) ; c'est sa réponse
qui portera les bonus nés du déplacement (lancer bonus et pioche après une capture) et les passifs des personnages
(Trot du Cheval). Les effets des cartes sur le dé (Dé Pipé, Lancer Maudit) seront ajoutés avec les cartes.
**À trancher en équipe** : au troisième 6, les déplacements déjà faits pendant ce tour sont-ils gardés (proposition)
ou annulés ?

**Erreurs** (contrôlées dans cet ordre)

| Ordre | Code HTTP | `error.code` | Quand |
|---|---|---|---|
| 1 | 401 | `UNAUTHENTICATED` | Jeton absent ou invalide |
| 2 | 404 | `GAME_NOT_FOUND` | Partie inconnue, ou le joueur n'en fait pas partie (on ne révèle pas son existence) |
| 3 | 409 | `GAME_NOT_PLAYING` | La partie n'est pas en cours (`waiting`, `ready`, `finished`, `abandoned`) |
| 4 | 422 | `INVALID_ACTION` | Corps invalide : pas un objet JSON, type inconnu, version manquante ou non entière, champ en trop (`details.fields` : tableau des noms de champs en cause, par exemple `["value"]`) |
| 5 | 403 | `NOT_YOUR_TURN` | Ce n'est pas le tour de ce joueur |
| 6 | 409 | `STALE_VERSION` | La version envoyée est périmée (`details.currentVersion` donne la version actuelle) |
| 7 | 422 | `WRONG_STEP` | Le tour n'est ni à l'étape `action` ni à l'étape `roll` |

**Côté serveur (obligatoire)**

- La vérification de la version, le tirage, l'insertion dans `actions` et `UPDATE games … SET version = version + 1
  WHERE id = ? AND version = ?` se font **dans une seule transaction**. Si l'`UPDATE` ne modifie aucune ligne : tout
  est annulé, réponse 409 `STALE_VERSION`, **aucun tirage n'est enregistré ni renvoyé** (impossible de « pêcher » un
  bon dé en provoquant des échecs).
- Une ligne de `actions` pour un lancer contient : la partie, le joueur, le type `roll`, la face, la version
  obtenue, la date, et un indicateur `automatic` (vrai quand le serveur lance seul après les 45 s du tour).
- La vue `/state` contient le dernier lancer (face, joueur), pour que les autres joueurs voient le dé.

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
