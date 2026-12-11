# Mise en place du dépôt (à faire une seule fois, par Bach)

Durée : environ 10 minutes.

## 1. Prérequis

- **Git** et **Python 3** installés (`git --version`, `python3 --version` — sous Windows : `py --version`)
- **GitHub CLI** : https://cli.github.com, puis :

```bash
gh auth login                 # choisir GitHub.com, HTTPS, se connecter avec le navigateur
gh auth refresh -s project    # autorise la création du tableau GitHub Projects
```

## 2. Créer le dépôt et le premier commit

Depuis le dossier décompressé `ludo-realm-of-shadows/` :

```bash
git init -b main
git config core.hooksPath .githooks
git add .
git update-index --chmod=+x .githooks/commit-msg scripts/setup-github.py   # utile sous Windows
git commit -m "chore(ci): initialise la structure du dépôt"
```

## 3. Lancer le script

Testez d'abord sans rien modifier :

```bash
python3 scripts/setup-github.py --dry-run
```

Puis pour de vrai :

```bash
python3 scripts/setup-github.py
```

Le script :

1. crée le dépôt **public** `bechirchaben/ludo-realm-of-shadows` et pousse le code ;
2. règle les fusions en « Squash and merge » et la suppression automatique des branches ;
3. invite **@OTCHO00** et **@Florian-lu** en écriture ;
4. crée les labels (zones, types, priorités MoSCoW, sprints) ;
5. crée les 5 jalons (sprints 0 à 4) avec leurs dates ;
6. crée les **80 issues** du plan, assignées à chacun ;
7. protège `main` (PR obligatoire, 1 relecture, CI verte, branche à jour) ;
8. crée le tableau GitHub Projects et y ajoute toutes les issues.

> Autre nom de dépôt ? `python3 scripts/setup-github.py --repo bechirchaben/autre-nom`

## 4. Après l'acceptation des invitations

GitHub refuse d'assigner une issue à quelqu'un qui n'a pas encore accepté l'invitation.
Le script crée alors l'issue sans assigné et vous prévient. Une fois que @OTCHO00 et
@Florian-lu ont accepté (lien : `https://github.com/bechirchaben/ludo-realm-of-shadows/invitations`) :

```bash
python3 scripts/setup-github.py --assign-only
```

## 5. Réglages du tableau (2 minutes, dans le navigateur)

Ouvrez le projet (lien affiché par le script) :

- **Vue Board** : colonnes `Todo` / `In Progress` / `Done` (ajoutez `In Review`).
- **Group by → Milestone** pour voir les sprints, ou un filtre `assignee:@me` pour sa propre liste.
- Une vue **Anomalies** filtrée sur `label:"type: bug"` (tableau de suivi des anomalies exigé).
- Dans *Workflows* du projet : activez « Item closed → Done » et « Pull request merged → Done ».

## 6. Envoyer à l'équipe

Message type pour le groupe :

> Le dépôt est prêt : https://github.com/bechirchaben/ludo-realm-of-shadows
> 1. Acceptez l'invitation GitHub
> 2. Lisez CONTRIBUTING.md (15 min, c'est ce qui nous évitera les conflits)
> 3. Faites la section « 4.0 Une seule fois, au premier clone »
> 4. Vos tâches : onglet Issues → filtre « Assignee: vous », ou docs/TACHES.md
