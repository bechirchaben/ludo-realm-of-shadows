# Guide de contribution — Ludo: Realm of Shadows

> À lire par toute l'équipe **avant le premier commit**. Ces règles évitent 95 % des conflits Git.
> En cas de doute : on demande sur le groupe avant de pousser, pas après.

Équipe : **@bechirchaben** (Bach) · **@OTCHO00** · **@Florian-lu**

---

## 1. Le modèle de branches : GitHub Flow

```
main  ●────────●────────●────────●──────── (protégée, toujours fonctionnelle)
       \      /  \      /   \     /
        feat/12-routeur  fix/31-de   feat/40-chat
```

- **`main`** est protégée : personne ne pousse dessus directement, même pas Bach.
  Tout passe par une **pull request** (PR) relue par **1 autre membre** et avec la **CI au vert**.
- **Une issue = une branche = une PR.** Pas de branche fourre-tout.
- Une branche vit **2 à 3 jours maximum**. Plus elle vit longtemps, plus elle diverge de `main`, plus les conflits sont gros.
- Une PR fait idéalement **moins de 400 lignes modifiées**. Si c'est plus gros, on découpe l'issue.
- Fusion en **Squash and merge** : 1 PR = 1 commit propre sur `main`. La branche est supprimée après fusion.

### Nommage des branches

```
<type>/<numéro-issue>-<description-courte>
```

| Type | Usage | Exemple |
|---|---|---|
| `feat` | nouvelle fonctionnalité | `feat/12-routeur-php` |
| `fix` | correction de bug | `fix/57-de-double-lancer` |
| `docs` | documentation, ADR, dossier | `docs/8-adr-synchronisation` |
| `refactor` | réécriture sans changer le comportement | `refactor/33-store-js` |
| `test` | tests uniquement | `test/61-cas-tests-api` |
| `chore` | config, Docker, CI, dépendances | `chore/3-docker-compose` |

---

## 2. Qui touche à quoi : les zones de responsabilité

C'est **la** règle anti-conflit la plus importante : chaque dossier a un responsable.
Le fichier [`.github/CODEOWNERS`](.github/CODEOWNERS) le demande automatiquement en relecteur.

| Zone | Responsable | Relecteur conseillé |
|---|---|---|
| `framework-php/`, `game/api/`, `docker-compose.yml`, migrations SQL | **@bechirchaben** | @OTCHO00 |
| `framework-js/`, `game/front/src/`, `docs/openapi/` | **@OTCHO00** | @bechirchaben |
| `framework-sass/`, `game/front/styles/`, `demo-app/` côté styles, `no-code/` | **@Florian-lu** | @OTCHO00 |
| `docs/`, `CLAUDE.md`, `.github/` | tout le monde, via PR | n'importe qui |

- Tu as besoin de modifier la zone de quelqu'un d'autre ? **Préviens-le d'abord** (commentaire dans l'issue ou message), puis fais une petite PR séparée.
- Les responsabilités ne sont **pas** des murs : chacun doit savoir expliquer les 3 frameworks à l'oral.
  C'est pour ça que chaque sprint contient des **relectures croisées** (cf. `docs/TACHES.md`).

---

## 3. Les fichiers « chauds » (partagés) et comment ne pas se marcher dessus

Ce sont ces fichiers qui créent les conflits. Règles spéciales :

| Fichier partagé | Règle |
|---|---|
| **Routes de l'API** | **un fichier par module** : `game/api/routes/auth.php`, `lobby.php`, `game.php`, `chat.php`, `admin.php`. Jamais un seul gros `routes.php`. |
| **Migrations SQL** | un fichier **par changement**, préfixé par date-heure : `20261215_1430_create_games.sql`. On **ne modifie jamais** une migration déjà fusionnée : on en crée une nouvelle. |
| **Contrat OpenAPI** | un fichier par groupe de routes dans `docs/openapi/paths/` (ex. `auth.yaml`, `games.yaml`), assemblés par `docs/openapi/openapi.yaml`. |
| **SASS** | un partiel par composant (`_button.scss`, `_card.scss`…). Le fichier `main.scss` ne contient que des `@use` : on ajoute **une ligne** à la fin, on ne réordonne pas. |
| **`composer.lock`, `package-lock.json`** | **jamais résolus à la main**. En cas de conflit : on prend la version de `main`, puis on relance `composer install` / `npm install`, et on commite le résultat. |
| **`CHANGELOG.md` de chaque framework** | modifié uniquement par le responsable du framework, au moment des tags. |
| **`docker-compose.yml`, `.env.example`** | modifiés uniquement via une PR `chore/…` dédiée, annoncée sur le groupe. |
| **`CLAUDE.md`** | mis à jour une fois par sprint, dans une PR dédiée (issue « Mettre à jour CLAUDE.md »). |

Fins de ligne : le fichier `.gitattributes` force `LF` partout. **Ne le supprimez pas** : sans lui, un Windows et un Mac créent des conflits sur des fichiers identiques.

---

## 4. Instructions de push, pas à pas

### 4.0 Une seule fois, au premier clone

```bash
git clone git@github.com:bechirchaben/ludo-realm-of-shadows.git
cd ludo-realm-of-shadows

# Identité (mettez le même e-mail que sur GitHub)
git config user.name  "Votre Nom"
git config user.email "vous@exemple.com"

# Réglages qui évitent les ennuis
git config pull.rebase true          # git pull = rebase, pas de commits "Merge branch…"
git config rebase.autoStash true     # met de côté vos modifs non commitées pendant un rebase
git config fetch.prune true          # nettoie les branches supprimées sur GitHub
git config core.hooksPath .githooks  # active la vérification du format des commits

cp .env.example .env                 # le .env n'est JAMAIS commité
```

### 4.1 Commencer une tâche

```bash
git switch main
git pull                                   # toujours partir d'un main à jour
git switch -c feat/12-routeur-php          # nom = type/numéro-issue-description
```

Sur GitHub : assignez-vous l'issue et passez-la dans **In progress** sur le tableau du projet.

### 4.2 Pendant la tâche (plusieurs fois par jour)

```bash
git add -p                                 # relisez ce que vous ajoutez, morceau par morceau
git commit -m "feat(php): ajoute le routeur avec paramètres dynamiques"

# Récupérer le travail des autres TOUS LES MATINS (et avant chaque push)
git fetch origin
git rebase origin/main                     # rejoue vos commits par-dessus le main à jour

git push -u origin feat/12-routeur-php     # premier push de la branche
git push                                   # pushs suivants
```

Après un `rebase`, Git refuse un push simple sur une branche déjà poussée. Utilisez :

```bash
git push --force-with-lease                # UNIQUEMENT sur VOTRE branche
```

`--force-with-lease` refuse d'écraser si quelqu'un d'autre a poussé entre-temps. **Jamais `--force` tout court, et jamais sur `main`.**

### 4.3 Ouvrir la pull request

```bash
gh pr create --fill --base main            # ou via le bouton sur GitHub
```

- Titre au format Conventional Commits (vérifié par la CI) : `feat(php): routeur avec paramètres dynamiques`
- Dans la description : `Closes #12` pour fermer l'issue automatiquement.
- Remplissez la checklist du modèle de PR.
- PR pas finie mais vous voulez un avis ? Ouvrez-la en **Draft**.

### 4.4 Relire la PR d'un collègue

- Délai de relecture visé : **dans la journée**. Une PR qui attend, c'est une branche qui vieillit.
- On teste en local si c'est du code :
  ```bash
  gh pr checkout 42
  ```
- Commentaires constructifs, avec une proposition. « Approve » seulement si vous savez expliquer le code.

### 4.5 Après la fusion

```bash
git switch main
git pull
git branch -d feat/12-routeur-php          # supprime la branche locale
```

---

## 5. Résoudre un conflit (ça arrivera quand même)

Pendant `git rebase origin/main`, si Git s'arrête sur un conflit :

```bash
git status                                 # liste les fichiers en conflit
# ouvrez chaque fichier, cherchez <<<<<<< ======= >>>>>>>
# gardez la bonne version (souvent : les DEUX modifications combinées)
git add chemin/du/fichier
git rebase --continue                      # passe au commit suivant
```

- Perdu ? `git rebase --abort` remet tout comme avant le rebase. Aucun risque.
- Conflit dans la zone d'un autre ? **Appelez-le** et résolvez ensemble (5 minutes en partage d'écran).
- Après la résolution : relancez l'application et les tests **avant** de pousser.

---

## 6. Format des commits : Conventional Commits

```
<type>(<portée>): <description à l'impératif, en minuscules>
```

- **Types** : `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`
- **Portées** : `php`, `js`, `sass`, `api`, `front`, `db`, `nocode`, `ia`, `docker`, `docs`, `ci`, `demo`
- Exemples :
  - `feat(api): ajoute la vue filtrée de l'état de la partie`
  - `fix(js): corrige la comparaison des clés dans le DOM virtuel`
  - `docs(adr): ADR-002 choix de l'interrogation courte`
  - `feat(php)!: change la signature du conteneur` (le `!` = changement cassant)

Le hook `.githooks/commit-msg` refuse les messages mal formés (activé par `git config core.hooksPath .githooks`).

---

## 7. Versions et tags des frameworks

Chaque framework a son propre `CHANGELOG.md` et ses tags (3 tags minimum chacun) :

| Jalon | Tags |
|---|---|
| Fin sprint 1 (20 déc.) | `php-v0.1.0`, `js-v0.1.0`, `sass-v0.1.0` |
| Fin sprint 3 (4 janv., fin du jeu) | `php-v0.2.0`, `js-v0.2.0`, `sass-v0.2.0` |
| Livraison | `php-v1.0.0`, `js-v1.0.0`, `sass-v1.0.0` |

```bash
git switch main && git pull
git tag -a php-v0.1.0 -m "framework-php v0.1.0"
git push origin php-v0.1.0
```

Seul le responsable du framework pose ses tags, après avoir mis à jour son `CHANGELOG.md`.

---

## 8. Rythme d'équipe

- **Point quotidien (5 min, écrit sur le groupe)** : ce que j'ai fini, ce que je fais, ce qui me bloque.
- **Sprints d'une semaine**, du sprint 0 au sprint 4 (= jalons GitHub, plan dans [`docs/SPRINTS.md`](docs/SPRINTS.md)). **Le jeu est terminé le 4 janvier.** En fin de sprint : revue + rétrospective, notées dans l'issue dédiée.
- **Chaque vendredi** : chacun remplit son journal de contribution (`docs/journaux/<pseudo>.md`).
- Chaque session d'assistant IA notable est notée dans `docs/journaux/sessions-ia.md` (au moins 5 au total, avec analyse critique).

## 9. Les interdits

- ❌ Pousser sur `main` ou fusionner sa propre PR sans relecture
- ❌ `git push --force` (sans `-with-lease`) ou forcer une branche qui n'est pas la sienne
- ❌ Commiter `.env`, des clés API (Mistral, Airtable, n8n) ou des mots de passe
- ❌ Modifier une migration déjà fusionnée
- ❌ Écrire un mot propre au jeu (pion, dé, carte, plateau…) dans `framework-php/`, `framework-js/` ou `framework-sass/`
- ❌ Laisser une PR sans réponse plus de 24 h
