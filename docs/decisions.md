# Décisions du projet

Chaque décision courante (outil, méthode, choix de l'utilisateur) : la date, ce qui a été décidé, pourquoi, et ce qui
a été écarté. La plus récente en bas. Les grandes décisions techniques demandées par l'école (synchronisation,
authentification, SGBD…) sont des **ADR** dans `docs/adr/`.

<!-- Modèle :

## AAAA-MM-JJ — Titre court

- **Besoin** : ce que l'utilisateur voulait, ou le problème rencontré.
- **Décision** : ce qui a été choisi.
- **Pourquoi** : les raisons.
- **Écarté** : les autres solutions et pourquoi elles n'ont pas été retenues.
-->

## 2026-12-11 — Méthode de travail avec agents et technologies autorisées

- **Besoin** : Florian, débutant, veut travailler avec Claude selon une méthode précise (modèle « Claude
  Construction ») : un chef de projet, trois sous-agents, du code propre et son accord avant chaque étape importante.
- **Décision** :
  - Claude (session principale) est chef de projet ; trois sous-agents dans `.claude/agents/` : `backend` (PHP et
    SQL), `frontend` (JS, HTML, Sass, CSS), `verificateur-qualite` (lecture seule, passe avant chaque commit d'étape).
  - Technologies autorisées : PHP et SQL côté serveur, JS, HTML, Sass et CSS côté interface, avec les frameworks du
    projet. Aucune bibliothèque, paquet ou service externe ajouté ; toute modification d'un framework est validée
    par l'utilisateur.
  - Le `CLAUDE.md` de l'équipe est **fusionné** avec celui du modèle : les règles non négociables de l'équipe sont
    gardées. Seule la règle 1 (aucun mot du jeu dans les frameworks) est précisée : « joueur » et « héros » ajoutés
    (comme dans le sujet de l'école), valable aussi en anglais, et le conteneur d'interface nommé `panel`.
  - Aucun commit ni push sans l'accord de l'utilisateur.
- **Pourquoi** : contraintes du projet d'école (frameworks fournis par les profs, à améliorer), et une méthode qui
  sépare les rôles, réserve les fichiers et fait relire chaque étape.
- **Écarté** : deux `CLAUDE.md` séparés (risque de règles contradictoires) ; plus de trois agents (inutile pour la
  taille du projet).

## 2026-12-11 — Exception : Composer et PHPStan

- **Besoin** : la règle « aucun outil externe » contredit la règle 6 de l'équipe et la CI, qui prévoient PHPStan.
- **Décision** : Composer est autorisé pour l'autoload PSR-4 et PHPStan uniquement (outil de vérification, jamais
  embarqué dans le jeu).
- **Pourquoi** : déjà décidé par l'équipe, déjà dans la CI, et le cahier des charges autorise Composer.
- **Écarté** : interdire PHPStan (la CI le prévoit, et il détecte des erreurs que `php -l` ne voit pas).

## 2026-12-11 — Vérifications sans rien installer

- **Besoin** : PHP n'est pas installé sur le poste de Florian, et aucun outil de test n'est présent.
- **Décision** : `php -l` lancé par l'image Docker officielle `php:8.3-cli` ; `node --check` pour le JS ; Sass compilé
  avec le Dart Sass du dossier de cours de Florian, en attendant un service Docker ; navigateur pour le reste.
- **Pourquoi** : Docker et Node sont déjà sur le poste ; aucune installation ni dépendance ajoutée au projet.
- **Écarté** : installer PHP ou XAMPP (hors de la stack Docker de l'équipe) ; `npm install sass` (interdit).

## 2026-12-11 — Base du framework PHP : la version de Florian

- **Besoin** : choisir entre deux versions du framework PHP du cours : celle de Florian
  (`Documents\php-framework`, identique à son zip « rendu ») et une version téléchargée le 11/12/2026
  (`php-framework (1).zip`).
- **Décision** : partir de la version de Florian. Plus tard, l'agent backend y ajoutera les classes de données
  (entités et « repositories ») que le prof attendait, reliées à PostgreSQL en requêtes préparées.
- **Pourquoi** : comparaison fichier par fichier. La version téléchargée s'arrête au chapitre 8 du cours
  (3 classes : `Request`, `Response`, `Router` ; le routeur n'appelle aucun contrôleur, et une exception mal écrite
  fait planter le serveur). Celle de Florian va jusqu'au chapitre 9 et au-delà (10 classes, dont
  `AbstractController`). Les deux passent `php -l`.
- **Écarté** : la version téléchargée (moins complète). Copie dans `framework-php/` seulement après l'accord de Bach
  (responsable du framework PHP).

## 2026-12-11 — Accessibilité visée dès le départ

- **Besoin** : le cahier des charges exige un jeu jouable au clavier, des annonces pour le lecteur d'écran et jamais
  la couleur seule.
- **Décision** : niveau RGAA AA visé dès la conception ; le vérificateur le contrôle à chaque étape d'interface.
- **Pourquoi** : bien plus simple à faire dès le début qu'après coup.
- **Écarté** : traiter l'accessibilité en fin de projet.
