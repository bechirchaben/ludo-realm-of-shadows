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
| POST | `/games` | Créer une partie (détaillé plus bas) | 201, 422 |
| POST | `/games/join` | Rejoindre par code (6 caractères) | 200, 404, 409 complète, commencée ou pseudo pris, 422 |
| POST | `/games/{id}/ready` | Se déclarer prêt | 200 |
| POST | `/games/{id}/start` | Lancer la partie (hôte, détaillé plus bas) | 204, 401, 403, 404, 409 |
| POST | `/games/{id}/leave` | Quitter la partie (détaillé plus bas) | 204, 401, 404 |
| POST | `/games/{id}/rematch` | Relancer une partie finie (détaillé plus bas) | 200, 401, 404, 409 |
| GET | `/games/{id}/state?since={version}` | Synchronisation de l'état | 200, 401, 404, 422 |
| POST | `/games/{id}/actions` | Envoyer une action (aujourd'hui : lancer, déplacement ; plus tard : pioche, carte, capacité) | 200, 401, 404, 403 pas son tour, 409 version ou partie pas en cours, 422 |
| GET | `/games/{id}/moves` | Coups possibles du joueur actif | 200 |
| GET | `/games/{id}/replay` | Historique pour le rejeu | 200, 404 |
| GET / POST | `/games/{id}/messages` | Lire / envoyer dans le chat (1 à 200 caractères) | 200, 201, 429 |
| GET | `/leaderboard` | Classement général | 200 |

## Partie de Ludo (détaillée)

> Écrit le 13/12/2026 à la demande de Florian, complété le 14/12/2026 par les traits des héros et le blocage, le 17/12/2026 par les pouvoirs des héros, puis
> par les cartes Jour, les pièges et le Tour Nocturne sans Paquet Sombre (`docs/regles.md`) : 2 à 4 joueurs, 60 s par tour. À valider par Bach. Noms de champs JSON en `camelCase`.

### Identité sans compte

Les comptes n'existent pas encore. Créer ou rejoindre une partie renvoie un **jeton secret** propre au joueur et à
cette partie, à renvoyer dans `Authorization: Bearer <jeton>`. Le serveur ne garde que son empreinte (SHA-256). Quand
les comptes arriveront, le jeton de connexion le remplacera ; le reste du contrat ne change pas.

### Créer, rejoindre

| Route | Corps | Réponse |
|---|---|---|
| `POST /api/games` | `{ "name": "Alice" }` | 201 `{ "token", "playerId", "game", "events" }` |
| `POST /api/games/join` | `{ "code": "K7M2QX", "name": "Bob" }` | 200, même forme |

- `name` : 2 à 20 caractères une fois les espaces du début et de la fin retirés, sans caractère de contrôle ni
  invisible ni accent combinant (le navigateur envoie le nom normalisé : `name.normalize("NFC")`), pas déjà pris dans la
  partie (sans tenir compte des majuscules).
- `code` : 6 caractères, majuscules ou minuscules acceptées. Caractères utilisés : `ABCDEFGHJKLMNPQRSTUVWXYZ23456789`
  (sans I, O, 0, 1, faciles à confondre).
- Chaque place a son camp : 1 `red`, 2 `blue`, 3 `green`, 4 `pink` (dans le sens du jeu). Les places sont données dans
  l'ordre **1, 3, 2, 4** : à deux joueurs, les camps sont ainsi face à face (rouge et vert), à égale distance, sauf si
  un joueur est parti de la salle d'attente entre-temps.
- `events` contient l'événement de cette arrivée (`joined`).
- L'**hôte** est le joueur présent arrivé le premier : celui qui a créé la partie, puis le suivant s'il la quitte. La partie ne commence jamais toute seule, même
  à 4 joueurs.

### Lancer la partie : `POST /api/games/{id}/start`

Sans corps (un corps reçu est ignoré, 16 Ko au plus). Réservé à l'hôte, dès que **2 joueurs** sont là. L'hôte a la main en premier et
le minuteur démarre. Réponse **204** sans corps : le navigateur redemande aussitôt l'état, comme les autres joueurs.

| Ordre | HTTP | `error.code` | Quand |
|---|---|---|---|
| 1 | 401 | `UNAUTHENTICATED` | Jeton absent ou inconnu |
| 2 | 404 | `GAME_NOT_FOUND` | Partie inconnue, ou le joueur n'en fait pas partie |
| 3 | 403 | `NOT_HOST` | Ce joueur n'est pas l'hôte |
| 4 | 409 | `GAME_ALREADY_STARTED` | Partie déjà lancée ou finie |
| 5 | 409 | `NOT_ENOUGH_PLAYERS` | Moins de 2 joueurs |

Deux demandes en même temps (double clic, arrivée d'un joueur pendant le lancement) passent l'une après l'autre : la
partie n'est lancée qu'une fois, et un joueur est soit dedans, soit refusé (`GAME_FULL`), jamais entre les deux.

### Quitter la partie : `POST /api/games/{id}/leave`

Sans corps (un corps reçu est ignoré, 16 Ko au plus). Possible à tout moment, même quand ce n'est pas son tour. Réponse **204**.
Son jeton ne vaut plus rien ensuite : toute demande reçoit 401 `UNAUTHENTICATED`. Un second envoi (double clic, réponse
perdue) reçoit donc 401, ce qui veut dire « déjà parti ».

| Statut | Effet |
|---|---|
| `waiting` | Le joueur disparaît de `players` ; sa place, son camp et son nom se libèrent. Si c'était l'hôte, `hostId` passe au joueur arrivé le premier parmi ceux qui restent. S'il était seul, la partie est supprimée |
| `playing`, joueur non classé | `left` devient vrai, ses 4 personnages quittent le plateau (`progress` `null`) et il reçoit **la dernière place encore libre** (4e, puis 3e si un autre part ensuite). Si c'était son tour, la main passe au suivant avec un minuteur neuf ; sinon le tour en cours continue. S'il ne reste qu'un joueur non classé, celui-ci reçoit la place libre et la partie passe à `finished` (`gameOver`) : à deux, il gagne |
| `playing`, joueur déjà classé | `left` devient vrai ; rang et personnages ne changent pas |
| `finished` | `left` devient vrai ; rien d'autre ne change |

Fermer son onglet ou perdre sa connexion **n'est pas** quitter : la place est gardée et la page rechargée reprend la partie.

Erreurs : 401 `UNAUTHENTICATED`, 404 `GAME_NOT_FOUND`.

### Relancer la partie : `POST /api/games/{id}/rematch`

Sans corps (même règle). Réservé aux parties finies. Le premier joueur qui le demande crée une **nouvelle partie** (il en est
l'hôte) ; les suivants y entrent, dans l'ordre de leurs demandes, avec leur nom. Personne n'y est mis sans l'avoir demandé.
Réponse 200, **même forme que créer une partie** (nouveau jeton, nouveau code) : la nouvelle partie est en `waiting`
et se lance comme les autres. L'ancienne partie reste lisible avec l'ancien jeton.

| Ordre | HTTP | `error.code` | Quand |
|---|---|---|---|
| 1 | 401 | `UNAUTHENTICATED` | Jeton absent ou inconnu, ou joueur parti |
| 2 | 404 | `GAME_NOT_FOUND` | Partie inconnue, ou le joueur n'en fait pas partie |
| 3 | 409 | `GAME_NOT_FINISHED` | La partie n'est pas finie |
| 4 | 409 | `GAME_FULL` | La nouvelle partie est complète ou déjà lancée |
| 5 | 409 | `NAME_TAKEN` | Ce nom est déjà dans la nouvelle partie (souvent le même joueur, dont la première réponse s'est perdue) |

Deux demandes en même temps passent l'une après l'autre : une seule nouvelle partie est créée. Si elle a été supprimée
(tout le monde l'a quittée), l'ancienne repasse à `rematch: false` (sa version augmente, sans événement) et la demande
suivante en crée une autre.

### Synchronisation : `GET /api/games/{id}/state?since={version}`

Chaque navigateur interroge cette route environ une fois par seconde, avec la dernière version qu'il connaît.

- Rien de neuf : 200 `{ "changed": false, "version": 41 }`.
- Sinon, ou sans `since` : 200 `{ "changed": true, "game": {…}, "events": […] }`.
- `since` : entier ≥ 0, sinon 422 `INVALID_REQUEST`. Supérieur à la version actuelle : état complet, sans événement.

**`game`**

```json
{
  "id": 12,
  "code": "K7M2QX",
  "status": "playing",
  "version": 41,
  "you": 3,
  "hostId": 3,
  "rematch": false,
  "players": [
    {
      "id": 3, "seat": 1, "camp": "red", "name": "Alice", "rank": null, "left": false,
      "handCount": 2, "cursed": false, "skipNext": false,
      "pawns": [
        { "pawn": 0, "character": "horse", "progress": 12, "shielded": false, "hidden": false, "cooldown": 0 },
        { "pawn": 1, "character": "knight", "progress": null, "shielded": false, "hidden": false, "cooldown": 2 },
        { "pawn": 2, "character": "mage", "progress": 57, "shielded": false, "hidden": false, "cooldown": 0 },
        { "pawn": 3, "character": "thief", "progress": 60, "shielded": false, "hidden": false, "cooldown": 0 }
      ]
    }
  ],
  "turn": {
    "playerId": 3, "step": "move", "face": 6, "sixesInARow": 1,
    "moves": [
      { "pawn": 0, "to": 18, "bounced": false, "trot": false, "shadow": false, "jump": false, "captured": [{ "playerId": 5, "pawn": 2 }] },
      { "pawn": 1, "to": 0, "bounced": false, "trot": false, "shadow": false, "jump": false, "captured": [] }
    ],
    "powerUsed": false,
    "powers": [],
    "cardPlayed": false,
    "cards": [],
    "loadedFace": null, "bonus": false, "sprintPending": false, "stealChoice": null,
    "remainingMs": 48200, "durationMs": 60000
  },
  "lastRoll": { "playerId": 3, "face": 6 },
  "clock": { "phase": "day", "round": 4, "roundsLeft": 2 },
  "hand": ["loadedDice", "forcePush"],
  "traps": [{ "card": "pitTrap", "square": 17 }],
  "deck": { "remaining": 6, "discarded": 1 }
}
```

| Champ | Sens |
|---|---|
| `status` | `waiting` (l'hôte n'a pas encore lancé la partie), `playing`, `finished` |
| `you` | Identifiant du joueur à qui appartient le jeton |
| `hostId` | Identifiant de l'hôte, seul à pouvoir lancer la partie. Utile seulement pendant `waiting` |
| `rematch` | Vrai si un joueur a déjà relancé cette partie finie : la nouvelle partie existe |
| `players` | Dans l'ordre des places ; 1 à 4 éléments pendant `waiting`, 2 à 4 ensuite. Des places peuvent manquer (1 et 3 à deux joueurs) |
| `rank` | Classement (1 = vainqueur), `null` tant que le joueur n'a ni fini ni quitté |
| `left` | Vrai si ce joueur a quitté la partie, en cours ou finie. Toujours faux pendant `waiting` |
| `shielded` | Vrai si ce personnage est protégé par la Protection arcanique d'un Mage de son camp (règle 15) : les pouvoirs adverses ne peuvent pas le viser |
| `progress` | `null` : à l'écurie · 0 à 54 : sur le circuit, en cases depuis **sa** case de départ · 55 à 59 : couloir, cases 1 à 5 · 60 : arrivé (case 6, au bout du couloir) |
| `turn` | `null` si la partie n'est pas en cours |
| `turn.step` | `roll` (lancer attendu) ou `move` (choix du personnage attendu) |
| `turn.face` | Face à jouer pendant `move`, `null` pendant `roll` |
| `turn.moves` | Déplacements permis avec cette face, un par personnage jouable, dans l'ordre des `pawn` ; vide pendant `roll`. `to`, `bounced`, `trot` et `captured` : même sens que dans l'événement `moved`. `jump` vrai : ce déplacement du Cheval utilise son Saut d'obstacle, donc le pouvoir du tour (règle 12). `shadow` vrai : le Voleur avance de 2 cases de plus, la nuit (règle 36). La nuit, `moves` est vide pour les autres joueurs que celui qui joue, et `captured` / `resisted` ne citent jamais un personnage caché (règle 33). Le navigateur **affiche** ces aperçus, il ne les recalcule pas |
| `turn.powerUsed` | Vrai si le joueur a déjà utilisé son pouvoir pendant ce tour (Saut compris) |
| `turn.powers` | Pouvoirs utilisables **maintenant** (voir ci-dessous) ; vide sauf pendant `roll`, avant le premier lancer du tour, si `powerUsed` est faux. Seulement les personnages qui ont au moins une cible (sauf le Coup de bouclier à l'aveugle de la nuit, règle 35). La nuit, vide pour les autres joueurs que celui qui joue |
| `turn.remainingMs` | Temps restant **calculé par le serveur** au moment de la réponse. Le navigateur fait défiler ce temps sans se fier à son horloge |
| `lastRoll` | Dernier lancer de la partie, `null` avant le premier |
| `hand` | **Les cartes du joueur `you` seulement**, dans l'ordre où il les a reçues (0 à 4 noms de cartes, règle 16). Jamais celles des autres |
| `players[].handCount` | Nombre de cartes en main de chaque joueur (0 à 4) : c'est tout ce qu'on sait des mains adverses |
| `players[].cursed` | Vrai si un Lancer maudit attend ce joueur : son prochain lancer sera divisé par 2 (règle 21) |
| `players[].skipNext` | Vrai si ce joueur est tombé dans une Fosse piégée : son prochain tour sera sauté (règle 27) |
| `clock` | Jour et nuit (règle 30). `phase` : `day` ou `night` ; `round` : numéro du tour complet en cours (1 au lancement) ; `roundsLeft` : tours complets restants dans cette phase, celui en cours compris (5 à 1 le jour, 2 à 1 la nuit). `null` quand la partie n'est pas en cours |
| `players[].pawns[].hidden` | Vrai **la nuit** pour un personnage adverse sur le circuit ou dans son couloir (règle 31) : `progress` vaut alors `null` et `shielded` faux, sans rien dire de plus. Toujours faux pour ses propres personnages et le jour |
| `traps` | **Les pièges posés par le joueur `you` seulement**, rangés par `square` (règle 26). Jamais ceux des autres. Liste vide si aucun ; `[]` aussi quand la partie n'est pas en cours |
| `deck` | `remaining` : cartes encore dans le Paquet Jour ; `discarded` : cartes dans la défausse. `null` quand la partie n'est pas en cours (`waiting`, `finished`) |
| `turn.cardPlayed` | Vrai si le joueur a déjà joué une carte pendant ce tour |
| `turn.cards` | Cartes jouables **maintenant** par le joueur `you` (voir « Cartes Jour ») ; vide pour les autres joueurs, et sauf pendant `roll` avant le premier lancer du tour si `cardPlayed` est faux |
| `turn.loadedFace` | Face choisie par un Dé pipé pour le prochain lancer de ce tour, sinon `null` |
| `turn.bonus` | Vrai si ce tour est le tour en plus donné par un Sprint double |
| `turn.sprintPending` | Vrai si un Sprint double a été joué pendant ce tour : le même joueur rejouera un tour complet ensuite |
| `turn.stealChoice` | `null`, sauf quand le Voleur a volé avec une main pleine et doit choisir (règle 39) : `{ "card": "loadedDice" }` pour le joueur qui choisit (la carte volée), `{ "card": null }` pour les autres |
| `players[].pawns[].cooldown` | Recharge du pouvoir de ce personnage (règle 38) : nombre de ses tours avant de pouvoir le réutiliser, 0 = disponible. Toujours 0 pour le Cheval. Visible de tous, même la nuit pour un personnage caché |

**`turn.powers`** : un élément par personnage qui peut utiliser son pouvoir, dans l'ordre des `pawn`, avec toutes ses
cibles permises et leur résultat déjà calculé. Comme `moves`, le navigateur les **affiche** sans les recalculer.

```json
"powers": [
  { "power": "shieldBash", "pawn": 1, "targets": [
    { "playerId": 5, "pawn": 2, "to": 13, "targetTo": 10, "captured": [{ "playerId": 7, "pawn": 0 }], "resisted": [] }
  ] },
  { "power": "swap", "pawn": 2, "targets": [
    { "playerId": 5, "pawn": 0, "to": 26, "targetTo": 18, "captured": [], "resisted": [] }
  ] }
]
```

| Champ | Sens |
|---|---|
| `power` | `shieldBash` (Coup de bouclier, Chevalier, règle 13), `swap` (Échange téléporté, Mage, règle 14) ou `steal` (Vol à la tire, Voleur, règle 23) |
| `pawn` | Le personnage du joueur qui utilise le pouvoir |
| `targets[].playerId`, `targets[].pawn` | Rangés par place, puis par personnage. Le personnage visé (un adversaire pour `shieldBash`, n'importe quel autre personnage pour `swap`) |
| `targets[].to` | Position (`progress`) **du personnage qui utilise le pouvoir** après l'effet : inchangée pour `shieldBash` |
| `targets[].targetTo` | Position du personnage visé après l'effet, comptée depuis **sa** case de départ |
| `targets[].captured`, `targets[].resisted` | Pour `shieldBash` : personnages capturés par le repoussé, ou Chevaliers qui lui résistent (règle 13). Toujours vides pour `swap` |
| `blind` | Seulement la nuit, pour `shieldBash` : `true`, `targets` est vide et l'élément a en plus `sides: ["ahead", "behind"]` (règle 35). Absent sinon |

**`events`** : ce qui s'est passé après `since`, du plus ancien au plus récent (au plus les 50 derniers) ; liste vide
sans `since`. Ils servent aux animations et aux messages ; **`game` reste toujours la vérité**. Chaque événement porte
`type`, `version` et `playerId`.

| `type` | Champs en plus | Quand |
|---|---|---|
| `joined` | — | Un joueur arrive |
| `started` | — | La partie commence (`playerId` : premier joueur) |
| `rolled` | `face`, `extraRoll`, `sixesInARow`, `turnCancelled`, `noMovePossible`, `loaded`, `cursed` | Un lancer (`loaded` : face choisie par un Dé pipé ; `cursed` : face divisée par un Lancer maudit) |
| `moved` | `pawn`, `from`, `to`, `bounced`, `trot`, `shadow`, `jump`, `captured: [{ "playerId", "pawn" }]`, `resisted: [{ "playerId", "pawn" }]`, `arrived`, `extraRoll`, et la nuit `hidden` (règle 33) | Un déplacement (`jump` : le Cheval a utilisé son Saut d'obstacle ; `from: null` : sortie de l'écurie ; `bounced` : est allé jusqu'à 54 puis a reculé jusqu'à `to` ; `trot` : le Cheval a avancé d'une case de plus que la face, jamais quand la face vient d'un Dé pipé ; `resisted` : Chevaliers adverses de la case d'arrivée, non capturés grâce à leur armure ; `arrived` : atteint 60 ; `extraRoll` : le même joueur relance, après un 6 ou une capture) |
| `powerUsed` | `power`, `pawn`, `target: { "playerId", "pawn" }`, `from`, `to`, `targetFrom`, `targetTo`, `captured`, `resisted`, et la nuit `hidden` (Échange, règle 33) ou `side` et `blind` (Coup de bouclier à l'aveugle, règle 35) | Un pouvoir utilisé (`power` : `shieldBash`, `swap` ou `steal` ; pour `steal`, en plus `stolen`, voir plus bas). `from` / `to` : positions du personnage qui l'utilise ; `targetFrom` / `targetTo` : celles du personnage visé, depuis sa propre case de départ. Pas de relance, même après une capture |
| `cardDrawn` | `count`, `cards`, `reason` | Ce joueur reçoit `count` cartes (`reason` : `start` au lancement, `turn` au début de son tour, `capture` après une capture). `cards` : leurs noms **pour lui seul**, `null` pour les autres joueurs |
| `cardPlayed` | `card`, et selon la carte `face`, `target`, `targetFrom`, `targetTo`, `captured`, `resisted` | Une carte jouée, visible de tous (règles 18 à 22). Pas pour les pièges : voir `trapSet` |
| `trapSet` | `card`, `square` | Ce joueur pose un piège (règle 25). `card` et `square` : **pour lui seul**, `null` pour les autres |
| `trapTriggered` | `ownerId`, `card`, `square`, `pawn`, `from`, `to`, `turnLost` | Un piège se déclenche, visible de tous (règle 27). `playerId` : la victime ; `ownerId` : celui qui l'avait posé ; `pawn` : le personnage piégé ; `from` / `to` : sa position avant et après (`to` = `from` pour une Fosse) ; `turnLost` : vrai pour une Fosse. Vient après le `moved` du même déplacement et après ses éventuels `deckShuffled` et `cardDrawn` de capture |
| `phaseChanged` | `phase`, `round` | La nuit tombe (`night`) ou le jour se lève (`day`) au début d'un tour complet (règle 30). `playerId` : celui dont le tour commence. Vient avant la pioche de ce tour |
| `stealResolved` | `kept`, `dropped`, `stolen`, `automatic` | Le Voleur à la main pleine a choisi (règle 39). `kept` : vrai s'il garde la carte volée (une de ses cartes part alors à la défausse), faux s'il jette la carte volée ; `dropped` : nom de la carte partie à la défausse, **pour lui seul**, `null` pour les autres ; `stolen` : la carte volée, pour le Voleur et le volé, `null` pour les autres (comme `powerUsed.stolen`) ; `automatic` : vrai seulement après un temps écoulé (alors `kept` faux), donné à tous. Le `stealResolved` automatique vient juste **après** le `timedOut` du même joueur |
| `turnSkipped` | — | Le tour de ce joueur est sauté à cause d'une Fosse piégée (règle 27) : pas de pioche, la main passe tout de suite |
| `deckShuffled` | `count` | La défausse est mélangée pour refaire le Paquet Jour (`playerId` : celui qui allait piocher) |
| `bonusTurn` | — | Ce joueur commence le tour en plus de son Sprint double |
| `timedOut` | — | Le temps de ce joueur est écoulé |
| `finished` | `rank` | Ce joueur a rentré ses 4 personnages |
| `left` | `name`, `rank` | Un joueur quitte la partie. `rank` : sa place, ou `null` pendant `waiting`, où il n'est plus dans `players` (d'où `name`) |
| `gameOver` | — | Classement complet (`playerId` : vainqueur) |
| `rematch` | — | Un joueur a relancé la partie finie (seulement pour celui qui crée la nouvelle partie) |

Un navigateur ignore les champs et les types qu'il ne connaît pas. Les `moved` enregistrés avant le 13/12/2026 au soir
n'ont pas `bounced` (absent veut dire faux) et leurs positions suivent l'ancien plateau de 52 cases. Ceux d'avant les
traits des héros (14/12/2026) n'ont ni `trot`, ni `extraRoll` (absents : faux), ni `resisted` (absent : liste vide).
Ceux d'avant les pouvoirs (17/12/2026) n'ont pas `jump` (absent : faux). Les `rolled` d'avant les cartes n'ont ni `loaded`
ni `cursed` (absents : faux). Un `powerUsed` de type `steal` porte en plus `stolen` : le nom de la carte volée pour le
voleur et le volé, `null` pour les autres. Les `moved` d'avant la nuit n'ont pas `shadow` (absent : faux). **La nuit**,
certains champs des événements sont cachés à certains joueurs : voir la règle 33.

### Jouer : `POST /api/games/{id}/actions`

- Lancer : `{ "type": "roll", "version": 41 }`. **Le navigateur ne choisit jamais la valeur** : le serveur la tire
  (`random_int(1, 6)`).
- Déplacer : `{ "type": "move", "version": 42, "pawn": 0 }`, avec `pawn` de 0 à 3 (toujours un de ses propres
  personnages : l'identité vient du jeton).
- Pouvoir : `{ "type": "power", "version": 42, "power": "swap", "pawn": 2, "target": { "playerId": 5, "pawn": 0 } }`.
- Carte : `{ "type": "card", "version": 42, "card": "loadedDice", "face": 6 }`. Champs selon la carte, et aucun autre :
  `loadedDice` → `face` (1 à 6) ; `doubleSprint` → rien ; `cursedRoll` → `target: { "playerId" }` ; `forcePush` →
  `target: { "playerId", "pawn" }` ; `pitTrap` et `spikeTrap` → `square` (entier JSON ; hors de 0 à 55 : 422 `ILLEGAL_CARD`).
  `power` : `shieldBash`, `swap` ou `steal` ; `target` : objet avec exactement `playerId` et `pawn` (entiers). La nuit,
  le Coup de bouclier s'envoie à la place avec `side` (`"ahead"` ou `"behind"`) et sans `target` :
  `{ "type": "power", "version": 42, "power": "shieldBash", "pawn": 1, "side": "ahead" }` (règle 35). `side` le jour, ou
  `target` pour un Coup de bouclier la nuit : 422 `INVALID_ACTION`. Le Saut du Cheval
  n'a pas d'action à lui : c'est un `move` dont l'élément de `turn.moves` a `jump` vrai.
- Choix après un Vol à la main pleine : `{ "type": "stealChoice", "version": 42, "drop": null }` pour jeter la carte
  volée, ou `"drop": 2` pour garder la carte volée et jeter la carte d'indice 2 de `hand` (entier de 0 à 3). Règle 39.
- `version` et `pawn` sont des **nombres entiers JSON** (`"41"` ou `41.5` sont refusés). Tout champ en trop (une
  valeur de dé, par exemple) est refusé.
- Réponse 200 : `{ "changed": true, "game", "events" }`, événements postérieurs à la `version` envoyée.

### Le plateau

Le circuit a **56 cases**, 14 par camp : 5 cases vers le centre, **la case d'angle**, 6 cases vers le bord et les 2 cases
du bout du bras (la suivante est le départ du camp suivant). La case commune d'un personnage est
`(14 × (place − 1) + progress) % 56`. Un personnage parcourt 55 de ces cases (0 à 54) : 54 est au bout de son bras,
**devant son couloir**. Il n'emprunte pas la dernière, juste avant son départ.

### Règles appliquées par le serveur

1. **Ordre** : places 1 → 2 → 3 → 4 → 1 ; une place vide ou un joueur classé est sauté.
2. **Sortie** : seulement avec un 6, vers sa case de départ (`progress` 0). **Déplacement** : exactement la face, sauf le
   trot du Cheval (règle 10).
3. **Arrivée, comme aux petits chevaux** (`progress` 54 est la case « devant le couloir ») :
   - **devant ou avant** : le personnage avance sans dépasser 54 ;
   - **entrée** : il entre toujours sur la case 1 (55), avec exactement un point de plus qu'il n'en faut pour arriver
     devant. Déjà devant, il lui faut donc un 1 ;
   - **trop loin** : s'il reste deux points ou plus, il va jusqu'à 54 puis **recule** du reste (`bounced`). Déjà devant, il
     recule donc de toute la face (2 à 6). Comme tout déplacement, il n'est obligatoire que si aucun autre n'est possible ;
   - **dans le couloir** : case par case, avec le numéro de la case suivante : 2 pour aller de la case 1 à la case 2, 3
     pour la case 3… et 6 pour passer de la case 5 à l'arrivée (60). Toute autre face : il ne peut pas bouger ;
   - arrivé, il ne bouge plus.

   | Position | Face | Résultat |
   |---|---|---|
   | 51 (à 3 cases) | 3 | 54, juste devant |
   | 51 | 4 | 55, case 1 du couloir |
   | 51 | 5 | 54 puis recule de 2 : 52 |
   | 51 | 6 | 54 puis recule de 3 : 51, la case d'où il vient (déplacement permis) |
   | 50 | 6 | 54 puis recule de 2 : 52 (plus loin qu'au départ, mais `bounced`) |
   | 54 (devant) | 1 | 55, case 1 du couloir |
   | 54 (devant) | 5 | recule de 5 : 49 |
   | 56 (case 2) | 3 / autre | 57 / ne peut pas bouger |
   | 59 (case 5) | 6 / autre | 60, arrivé / ne peut pas bouger |

4. **Relance** : après un 6 ou après une capture, le joueur relance avec le même minuteur ; un 6 qui capture ne donne qu'une
   relance. Avec un 6, il relance aussi tout de suite si aucun personnage ne peut bouger (pas de relance s'il
   vient de rentrer son dernier personnage : son tour s'arrête). **Troisième 6 de suite** : le tour s'arrête sans
   déplacement ; les déplacements déjà faits sont gardés.
5. **Aucun déplacement possible sans 6** : la main passe tout de suite au joueur suivant (`noMovePossible`).
6. **Capture** : finir sur une case du circuit renvoie à l'écurie **tous** les personnages adverses qui s'y trouvent.
   Pas de capture sur les cases protégées (départs et étoiles : `progress` 0, 9, 14, 23, 28, 37, 42, 51) ni dans un
   couloir. Après un recul, seule la case finale compte. **Armure du Chevalier** (`knight`) : il n'est capturé que si la face
   jouée est un 6 ; sinon il reste sur la case avec l'arrivant (`resisted`) et les autres personnages adverses de cette case
   sont capturés normalement.
7. **Minuteur** : 60 s pour **tout le tour**, relances comprises. À la fin, la main passe au suivant, sans coup
   automatique. Le serveur contrôle l'échéance à chaque requête sur la partie (état ou action), avant de la traiter ;
   le nouveau tour démarre alors avec 60 s. Une action arrivée trop tard reçoit donc 403 `NOT_YOUR_TURN`.
8. **Fin** : le premier à rentrer ses 4 personnages gagne (`rank` 1). Les autres continuent ; quand il ne reste qu'un
   joueur non classé, il reçoit le rang encore libre (le dernier si personne n'a quitté la partie, sans événement `finished` : il n'a pas tout rentré, seulement `gameOver`) et
   la partie passe à `finished`.
9. **Blocage** : deux personnages d'un même joueur ou plus sur une case du circuit, protégée ou non.
   - Un adversaire ne peut ni s'y arrêter ni la traverser, à l'aller comme pendant un recul, ni sortir de l'écurie si le
     blocage est sur sa case de départ. Le déplacement est alors interdit en entier (pas d'avance partielle).
   - Son propriétaire la traverse librement, mais ne peut pas y arrêter un troisième personnage. Cette limite de 2 ne vaut que
     sur le circuit, pas dans le couloir ni à l'arrivée. Le personnage qui se déplace n'est pas compté : après un recul, il
     peut revenir sur la case d'où il vient.
   - Quitter une case partagée avec un blocage adverse est permis ; y repasser pendant un recul ne l'est pas.
   - Deux personnages de joueurs différents sur une case ne forment pas un blocage.
10. **Trot du Cheval** (`horse`) : sur le circuit, avec un 1, un 3 ou un 5 tiré au dé (pas avec une face choisie par un
    Dé pipé, règle 19), il avance de la face **plus une case** (`trot` vrai),
    si l'arrivée est au plus à 54 et si le trajet est permis (blocage, limite de 2). Sinon il avance de la face, comme les
    autres. Le joueur ne choisit pas. Pas de trot à la sortie de l'écurie ni dans le couloir. La face reste celle du dé : un
    5 qui avance de 6 cases ne perce pas l'armure du Chevalier et ne donne pas de relance.
11. **Pouvoirs** : **un seul par tour**, tous personnages confondus (`turn.powerUsed`), et seulement par un personnage du
    circuit (`progress` 0 à 54). Le Coup de bouclier et l'Échange se jouent pendant `roll`, **avant le premier lancer du
    tour** (pas après une relance) ; ils ne changent ni l'étape ni le minuteur. Le Saut se choisit en déplaçant le Cheval.
    **Distance** entre deux personnages du circuit : nombre de cases du circuit commun qui les séparent, dans le sens le
    plus court (0 à 28). Un personnage à l'écurie, dans un couloir ou arrivé n'est jamais à portée.
12. **Saut d'obstacle** (Cheval) : quand son déplacement (trot compris) est interdit **seulement** à cause de blocages
    adverses, et que le pouvoir du tour est libre, il peut **passer par-dessus le premier blocage adverse** de son
    trajet (`jump` vrai dans `turn.moves`). Il ne peut pas s'arrêter dessus ; un deuxième blocage l'arrête comme avant.
    Le saut n'est jamais proposé quand le Cheval peut jouer sans lui. Pas de saut pour sortir de l'écurie. Un recul qui
    repasse sur le blocage déjà sauté compte comme un deuxième blocage ; deux blocages sur une même case comptent pour un.
13. **Coup de bouclier** (Chevalier, `shieldBash`) : vise un **adversaire à distance 1** (devant ou derrière), qui n'est
    ni sur une case protégée ni `shielded`. Il recule de **3 cases** sur son propre parcours (`targetTo` =
    `progress` − 3, jamais moins que 0 : il s'arrête sur sa case de départ), en passant par-dessus tout. Sur la case
    d'arrivée : si elle est protégée, rien de plus ; sinon le repoussé **capture** les personnages des autres joueurs qui
    s'y trouvent, comme s'il y arrivait par un déplacement **sans 6** (les Chevaliers résistent, `resisted`). Ses propres
    alliés restent (une pile de 3 est alors possible, ou de 4 dans une partie ancienne). Aucune relance, pour personne.
14. **Échange téléporté** (Mage, `swap`) : échange sa place avec **n'importe quel autre personnage du circuit de 1 à 10
    cases** (pas sur sa propre case : rien ne bougerait), allié ou adverse. Un adversaire ne peut pas être visé s'il est sur une case protégée ou `shielded`.
    L'échange est refusé s'il ferait passer l'un des deux derrière sa case de départ ou au-delà de 54 (pour chacun,
    nouvelle position entre 0 et 54, à 10 cases au plus de l'ancienne sur son propre parcours), ou s'il mettait un
    troisième personnage d'un même joueur sur une case. Il passe par-dessus les blocages et ne capture personne.
15. **Protection arcanique** (Mage, automatique) : un Mage posé sur une **case protégée** protège les personnages de
    **son** joueur à 3 cases ou moins, lui compris (`shielded` vrai). Ils ne peuvent pas être visés par les pouvoirs
    adverses ni par la Poussée de force. Elle ne protège pas d'une capture par déplacement, ni du Lancer maudit (il vise un joueur).

### Cartes Jour

Règles 16 à 23 (étape 3, demande de Florian du 17/12/2026). Noms des cartes dans l'API : `loadedDice` (Dé pipé),
`doubleSprint` (Sprint double), `cursedRoll` (Lancer maudit), `forcePush` (Poussée de force), et depuis l'étape 4
`pitTrap` (Fosse piégée) et `spikeTrap` (Case à pics), voir « Pièges ».

**`turn.cards`** : un élément par **sorte** de carte de la main qu'on peut jouer maintenant (deux Dés pipés : un seul
élément), dans l'ordre de `hand`, avec ses cibles permises et leur résultat déjà calculé. Le navigateur les affiche.

```json
"cards": [
  { "card": "loadedDice", "faces": [1, 2, 3, 4, 5, 6] },
  { "card": "doubleSprint" },
  { "card": "cursedRoll", "targets": [{ "playerId": 5 }, { "playerId": 7 }] },
  { "card": "forcePush", "targets": [
    { "playerId": 5, "pawn": 2, "targetTo": 16, "captured": [], "resisted": [] }
  ] }
]
```

16. **Paquet Jour** : 15 cartes, Dé pipé ×3, Sprint double ×2, Lancer maudit ×3, Poussée de force ×3, Fosse piégée ×2,
    Case à pics ×2 (Éclipse viendra à l'étape 5). Une partie lancée avant l'étape 4 garde ses 11 cartes. Le serveur le mélange au lancement de la partie et chaque joueur reçoit
    **2 cartes** (`cardDrawn`, `reason: "start"`). **Main : 4 cartes au plus** ; avec 4 cartes, on ne pioche pas (la
    carte reste dans le paquet). Paquet vide au moment de piocher : la défausse est mélangée pour le refaire
    (`deckShuffled`) ; si elle est vide aussi, on ne pioche pas. Les cartes jouées vont à la défausse (un piège posé y va quand il se déclenche ou disparaît, règles 27 et 28). Un joueur qui
    quitte la partie **ou qui vient d'être classé** (événement `finished`) met sa main dans la défausse (`handCount` 0). Les tirages (mélange, pioche, vol) sont faits par le serveur
    (`random_int`) et enregistrés dans `actions`.
17. **Pioche** : automatique, **1 carte au début de chaque tour** (tour en plus du Sprint double compris), pas après
    une relance. **Capture** par un déplacement : 1 carte en plus, en même temps que la relance. Pas de carte pour une
    capture faite par un repoussé (Coup de bouclier, Poussée de force).
18. **Jouer une carte** : **une seule par tour**, pendant `roll`, **avant le premier lancer du tour** (comme les pouvoirs,
    et en plus du pouvoir du tour), dans l'ordre qu'on veut. Ni l'étape ni le minuteur ne changent. La carte jouée part à
    la défausse. Les cartes `cursedRoll` et `forcePush` sans cible permise ne sont pas proposées.
19. **Dé pipé** (`loadedDice`, `face` 1 à 6) : le prochain lancer de ce tour donne cette face (`loaded` vrai). Il annule
    un Lancer maudit qui attendait ce joueur (`cursed` repasse à faux). Un 6 choisi sort de l'écurie, avance de 6 et
    perce l'armure du Chevalier, mais **ne donne pas de relance** et ne compte pas dans `sixesInARow`. Le Cheval
    ne trotte pas : il avance exactement de la face choisie (`trot` faux), même avec un 1, un 3 ou un 5 (19/12/2026).
20. **Sprint double** (`doubleSprint`) : quand ce tour s'arrête (fin normale, troisième 6 ou temps écoulé), le même
    joueur **rejoue un tour complet** : pioche, carte, pouvoir, lancer, nouveau minuteur de 60 s (`bonusTurn`). Pas
    jouable pendant ce tour en plus (`turn.bonus`). Rien si le joueur a fini ou est parti entre-temps.
21. **Lancer maudit** (`cursedRoll`, `target.playerId`) : vise un adversaire encore en jeu (ni classé ni parti) qui n'est
    pas déjà maudit. Le **premier lancer qu'il fera ensuite** (un tour fini sans lancer ne l'efface pas) est divisé par 2, arrondi à l'inférieur, au moins 1
    (1, 2, 3 → 1 ; 4, 5 → 2 ; 6 → 3) : `cursed` vrai, et un 6 devenu 3 ne donne pas de relance. Annulé par un Dé pipé.
22. **Poussée de force** (`forcePush`, `target` personnage) : vise un personnage adverse du circuit, à n'importe quelle
    distance, ni sur une case protégée ni `shielded`. Il recule de **2 cases**, avec exactement la règle du Coup de
    bouclier pour le reste (règle 13 : jamais moins que 0, capture sur une case non protégée, armure, aucune relance).
23. **Vol à la tire** (Voleur, pouvoir `steal`, règle 11) : `target` est un personnage adverse du circuit à **4 cases ou
    moins** du Voleur, ni sur une case protégée ni `shielded`, dont le joueur a au moins une carte. Avec une main pleine,
    voir la règle 39. Le Voleur prend **une carte au hasard** de ce joueur (`stolen`). Dans `turn.powers`, un seul
    élément de `targets` par adversaire volable (son premier personnage à portée) ; `to` et `targetTo` ne changent pas,
    `captured` et `resisted` sont vides. Le serveur accepte tout personnage de ce joueur qui remplit les conditions.

### Pièges

Règles 24 à 29 (étape 4, décisions de Florian du 18/12/2026).

**Case commune** (`square`, 0 à 55) : la case du circuit vue par tous, `(14 × (place − 1) + progress) % 56` (voir « Le
plateau »). Cases protégées : 0, 9, 14, 23, 28, 37, 42, 51.

Dans `turn.cards`, un piège a la liste des cases où le joueur peut le poser **d'après ce qu'il sait** :

```json
{ "card": "pitTrap", "squares": [1, 2, 3, 5, 6] }
```

24. **Cartes** : `pitTrap` (Fosse piégée) et `spikeTrap` (Case à pics), 2 exemplaires chacune. Elles suivent la règle 18
    (une carte par tour, pendant `roll`, avant le premier lancer).
25. **Poser** (`square`) : une case commune **non protégée**, où il n'y a **aucun personnage** et **pas déjà un piège de
    ce joueur**. `squares` ne tient compte que de cela (rangées par numéro) : il ne retire **jamais** les cases des pièges
    des autres joueurs, sinon il les révélerait. Si un autre joueur a déjà un piège sur la case : 422 `ILLEGAL_CARD`
    (`message` : « Un piège est déjà caché sur cette case. »), rien n'est enregistré ; le joueur peut réessayer
    ailleurs pendant ce tour (Florian accepte qu'il apprenne ainsi où est ce piège). La carte quitte la main et devient un
    piège du plateau (ni défausse ni paquet). Événement `trapSet`.
26. **Secret** : la position et la sorte d'un piège ne sont envoyées **qu'à celui qui l'a posé** (`traps`, `trapSet`),
    jusqu'à son déclenchement. Aucun autre champ ne les laisse deviner (`turn.moves`, `turn.cards`, `turn.powers`
    n'en parlent pas).
27. **Déclenchement** : quand un personnage d'un **adversaire** du poseur **termine un `move`** (déplacement après un
    lancer, trot, recul de l'arrivée et Saut compris) **sur la case du piège**, sur le circuit. Pas pour : les personnages du
    poseur ; le Voleur (`thief`, Marche ombragée : le piège reste, rien n'est dit) ; un passage sans arrêt ; une arrivée
    par Coup de bouclier, Poussée de force, Case à pics ou Échange. La Protection arcanique (`shielded`) ne protège pas.
    Le déplacement est d'abord résolu normalement (captures, armure, carte de capture), puis le piège : `trapTriggered`,
    le piège disparaît et sa carte va à la défausse.
    - **Fosse piégée** : le tour de la victime s'arrête tout de suite, **sans relance** (même après un 6 ou une capture :
      `extraRoll` du `moved` est alors faux), et `skipNext` devient vrai. Son **prochain tour** (y compris un tour en plus
      de Sprint double, qui donne alors `bonusTurn` puis `turnSkipped`) est sauté : événement `turnSkipped`, pas de
      pioche, pas de minuteur, la main passe au suivant ; `skipNext` repasse à faux. Un Lancer maudit qui l'attendait
      reste. Pour un joueur parti ou classé, `skipNext` peut rester vrai, sans effet.
    - **Case à pics** : le personnage piégé recule de **5 cases** sur son propre parcours (`to` = `from` − 5, jamais
      moins que 0), en passant par-dessus tout, **sans capturer personne** (il peut finir sur une case occupée, une pile
      de 3 alliés est alors possible). La relance éventuelle de ce déplacement est gardée.
28. **Poseur parti ou classé** : ses pièges disparaissent sans événement (ils étaient secrets) et leurs cartes vont à
    la défausse.
29. Le Saut d'obstacle du Cheval ne concerne que les blocages ; passer sur un piège ne fait déjà rien.

### Tour Nocturne (étape 5a)

Décisions de Florian du 19/12/2026, à valider par Bach et @OTCHO00 (`docs/regles.md`). Le Paquet Sombre, la carte
« Éclipse » et les pièges de la nuit viendront à l'étape 5b.

30. **Rythme** (`clock`) : **5 tours complets de jour, puis 2 de nuit**, en boucle. Un tour complet est fini quand chaque
    joueur encore en jeu (ni classé ni parti) a eu son tour une fois : un tour sauté (`turnSkipped`) compte, le tour en plus
    d'un Sprint double (`bonusTurn`) ne compte pas, une relance non plus. Le nouveau tour complet commence avec le tour du
    joueur suivant ; si la phase change, l'événement `phaseChanged` vient alors, avant la pioche de ce tour. Une partie déjà
    en cours au moment de la mise à jour commence son compte au tour complet 1, de jour.
31. **Ce qui est caché la nuit** : la position des personnages **adverses** sur le circuit et dans les couloirs
    (`progress` 0 à 59 : `hidden` vrai, `progress` `null`, `shielded` faux). Restent visibles : les écuries
    (`progress` `null` et `hidden` faux), les arrivées (60), `lastRoll`, `handCount`, `cursed`, `skipNext`, les
    cartes jouées. Ses propres personnages et ses propres pièges restent visibles.
32. **Blocages** : la nuit, un blocage adverse **ne bloque pas** (ni à la traversée, ni à l'arrivée) ; le Saut d'obstacle
    n'est donc jamais proposé la nuit (`jump` faux). La limite de 2 de ses propres personnages par case reste.
33. **Capture surprise et événements cachés** : un déplacement qui s'arrête sur un adversaire caché le capture comme de
    jour (relance et carte comprises ; pas sur une case protégée ; armure du Chevalier). `turn.moves` ne l'annonce pas
    (`captured` / `resisted` ne citent jamais un personnage caché pour celui qui joue). Pour **les autres joueurs** :
    - `moved` d'un adversaire : `hidden` vrai, `pawn`, `from`, `to` valent `null` et `bounced`, `trot`, `shadow`, `jump`
      faux, sauf si `arrived` est vrai (`pawn` et `to` 60 sont alors donnés). `captured` reste donné (les écuries sont
      visibles) ; `resisted` ne cite que les personnages du lecteur ;
    - `powerUsed` `swap` : `hidden` vrai, `pawn`, `target`, `from`, `to`, `targetFrom`, `targetTo` valent `null` ;
    - `trapTriggered` : le poseur et la victime reçoivent tout ; les autres reçoivent `hidden` vrai et `square`, `pawn`,
      `from`, `to` à `null` (`card`, `ownerId` et `turnLost` restent donnés) ;
    - le joueur qui joue reçoit tout sur ses propres personnages (`hidden` absent ou faux).
    Le jour, `hidden` est absent des événements (faux).
34. **Pouvoirs et cartes qui visent un personnage adverse** : refusés la nuit et jamais proposés : Poussée de force
    (`forcePush` absent de `turn.cards`), Vol à la tire, Échange avec un adversaire (`swap` ne propose que ses propres
    personnages, à 10 cases au plus) ; sinon 422 `ILLEGAL_CARD` ou `ILLEGAL_POWER` (« impossible la nuit »). Le Lancer
    maudit reste permis (il vise un joueur). Poser un piège : la case doit seulement être sans **ses propres**
    personnages, non protégée et sans piège à soi ; un adversaire caché peut s'y trouver (règle 25 adaptée).
35. **Coup de bouclier à l'aveugle** (`shieldBash`, `side`) : la nuit, proposé dès que le Chevalier est sur le circuit
    (0 à 54), avant le premier lancer, si `powerUsed` est faux (`blind` vrai, `targets` vide, `sides`). Il frappe la case
    commune juste devant (`ahead`, progress + 1) ou juste derrière (`behind`, progress − 1, la case d'avant sur le circuit
    commun ; devant 54, c'est l'entrée de son couloir, où aucun adversaire ne peut être). S'il y a un ou plusieurs personnages
    adverses non protégés (ni case protégée, ni `shielded`), **un seul**, tiré au hasard par le serveur, est repoussé comme
    à la règle 13. Sinon rien ne bouge. Le pouvoir du tour est utilisé dans tous les cas. Événement `powerUsed` : `power`,
    `pawn`, `side` (donnés à tous), `blind` vrai (pas de `hidden` : `blind` suffit), `from` = `to` (position du Chevalier, pour lui seul ; `null` pour les autres), et
    `target`, `targetFrom`, `targetTo`, `captured`, `resisted` à `null` **pour tous, Chevalier compris**, sauf pour le
    joueur repoussé, qui reçoit tout (`captured` reste donné à chaque joueur dont un personnage a été capturé, pour ses
    seuls personnages). Celui qui frappe ne sait donc jamais s'il a touché.
36. **Voleur la nuit** (`thief`) : sur le circuit, il avance de la face **plus 2 cases** (`shadow` vrai), si l'arrivée
    est au plus à 54 et si le trajet est permis ; sinon de la face. Pas de bonus avec une face de Dé pipé (comme le trot).
    La face reste celle du dé (armure, relance).
37. Le reste ne change pas la nuit (sauf la recharge des pouvoirs, règle 38, qui s'applique de jour comme de nuit) : 60 s par tour, pioche, pièges, armure, étoiles, Protection du Mage, Dé pipé, Sprint
    double, Lancer maudit.

### Recharge des pouvoirs et Vol à la main pleine

Décisions de Florian du 20/12/2026, à valider par Bach et @OTCHO00.

38. **Recharge** (`cooldown`) : après avoir utilisé son pouvoir, un personnage doit attendre : **Mage** (Échange, même avec
    un allié) **3**, **Chevalier** (Coup de bouclier, de jour comme à l'aveugle la nuit) **2**, **Voleur** (Vol) **3**,
    **Cheval** (Saut) **0** (jamais de recharge). Le compteur prend cette valeur au moment où le pouvoir est utilisé, puis
    baisse de 1 **au début de chaque tour de ce joueur** (un tour sauté par une Fosse compte ; le tour en plus d'un Sprint
    double ne compte pas ; une relance non plus). À 0, le pouvoir revient. Un personnage en recharge n'apparaît pas dans
    `turn.powers` ; sinon 422 `ILLEGAL_POWER` (« pouvoir en recharge »). La règle « un seul pouvoir par tour » (11) reste.
    Les parties déjà commencées démarrent avec tous les compteurs à 0.
39. **Vol à la main pleine** : le Vol est permis même avec 4 cartes. Le Voleur prend la carte au hasard comme d'habitude
    (`powerUsed`, `stolen`), mais elle n'entre pas encore dans sa main : `turn.stealChoice` attend son choix, pendant
    `roll`. Tant qu'il n'a pas choisi, lancer, jouer une carte ou un pouvoir sont refusés (422 `WRONG_STEP`), et `turn.cards`
    et `turn.powers` sont vides. Action
    `stealChoice` : `drop` `null` jette la carte volée dans la défausse ; `drop` = indice d'une carte de `hand` (0 à 3) la
    jette et met la carte volée à sa place (à la fin de `hand`). Indice hors de la main : 422 `ILLEGAL_POWER`. Si le temps
    du tour finit avant le choix, la carte volée va à la défausse (`stealResolved` automatique), puis le tour passe comme
    d'habitude. Le volé sait toujours quelle carte on lui a prise (`stolen`) ; les autres ne savent pas quelle carte part à
    la défausse. Avec moins de 4 cartes, rien ne change : la carte volée entre dans la main.

**Information cachée** : `hand`, `traps` et le contenu des cartes piochées, volées ou posées ne sont envoyés **qu'au
joueur concerné** (et au volé pour `stolen`), dans l'état comme dans les événements. L'ordre du paquet n'est jamais envoyé.
La nuit, la position des personnages adverses n'est jamais envoyée (règles 31 et 33), y compris dans l'historique relu.

### Erreurs (contrôlées dans cet ordre pour une action)

| Ordre | HTTP | `error.code` | Quand |
|---|---|---|---|
| 1 | 401 | `UNAUTHENTICATED` | Jeton absent ou inconnu |
| 2 | 404 | `GAME_NOT_FOUND` | Partie inconnue, ou le joueur n'en fait pas partie (on ne révèle pas son existence) |
| 3 | 409 | `GAME_NOT_PLAYING` | La partie n'est pas en cours |
| 4 | 422 | `INVALID_ACTION` | Corps invalide, type inconnu, champ manquant, mal typé ou en trop (`details.fields` : noms des champs en cause) |
| 5 | 403 | `NOT_YOUR_TURN` | Ce n'est pas le tour de ce joueur |
| 6 | 409 | `STALE_VERSION` | Version périmée (`details.currentVersion`) |
| 7 | 422 | `WRONG_STEP` | Choix du Vol attendu (règle 39), choix du Vol sans Vol en attente, lancer pendant `move`, déplacer pendant `roll`, ou pouvoir ou carte après le premier lancer du tour |
| 8 | 422 | `ILLEGAL_MOVE` | Ce personnage ne peut pas jouer cette face (face, couloir, blocage ou case pleine) |
| 8 | 422 | `ILLEGAL_CARD` | Carte refusée (pas dans la main, déjà une carte jouée ce tour, cible, face ou case interdite, piège déjà caché sur la case) ; `message` dit pourquoi |
| 8 | 422 | `ILLEGAL_POWER` | Pouvoir refusé (déjà utilisé ce tour, mauvais personnage, personnage hors du circuit, cible inconnue, hors de portée, protégée ou interdite, en recharge (règle 38) ; pour `stealChoice`, indice `drop` hors de la main (règle 39)) ; `message` dit pourquoi. `target.pawn` hors de 0 à 3 : 422 `INVALID_ACTION` |

Créer ou rejoindre : 422 `INVALID_REQUEST` (`details.fields`), 404 `GAME_NOT_FOUND` (code inconnu), 409 `GAME_FULL`
(déjà 4 joueurs, partie commencée ou finie), 409 `NAME_TAKEN`. Route inconnue : 404 `NOT_FOUND` ; mauvaise méthode : 405
`METHOD_NOT_ALLOWED` ; corps de plus de 16 Ko : 413 `PAYLOAD_TOO_LARGE` ; erreur interne : 500 `INTERNAL_ERROR`, **sans détail technique**.

### Côté serveur (obligatoire)

- Contrôle de la version, tirage, insertion dans `actions` et `UPDATE games … SET version = version + 1 WHERE id = ?
  AND version = ?` dans **une seule transaction**. Si l'`UPDATE` ne modifie aucune ligne : tout est annulé, 409
  `STALE_VERSION`, aucun tirage n'est enregistré ni renvoyé.
- Chaque événement est une ligne de `actions` (partie, joueur, type, version obtenue, données, date, indicateur
  `automatic` vrai quand le serveur agit seul) : l'historique suffira pour le rejeu.

### Prévu pour la suite

Le Paquet Sombre et la carte « Éclipse » (étape 5b) ajouteront des cartes, des types d'action et d'événement, et les
pièges de la nuit. La pioche reste automatique : pas d'étape `draw`.

## Administration (outils no code)

| Méthode | Route | Rôle |
|---|---|---|
| GET | `/admin/reports` | Messages signalés |
| PATCH | `/admin/messages/{id}` | Masquer ou rétablir un message |
| GET | `/admin/stats` | Statistiques |

## À préciser (avec Bach, avant de coder chaque route)

- Le corps JSON exact de chaque requête et de chaque réponse (noms des champs).
- Le mode de synchronisation : interrogation régulière de `/state?since=` retenue pour la version 1 ; ADR à écrire.

## Manquant par rapport au sujet (à ajouter avec Bach)

- **Signaler un message** du chat (nécessaire pour « masqué après 3 signalements »).
- **Exporter mes données** (RGPD : export et suppression du compte).
- **Historique de mes parties** (profil).
