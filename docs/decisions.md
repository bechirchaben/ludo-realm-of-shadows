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

## 2026-12-11 — Sources des frameworks JS et SASS confirmées

- **Besoin** : savoir si les copies mises dans le dépôt sont les versions les plus complètes.
- **Décision** : JS = `web_api`, identique à la dernière version du dépôt du prof
  (https://github.com/kmarques/decode-js, 07/12/2026). SASS = la version du dossier de cours de Florian, plus
  complète que le dépôt du prof (https://github.com/EdouardSombie/TP2-framework, arrêté à la 1re séance du
  30/11/2026 : ni composants ni mise en page).
- **Pourquoi** : comparaison fichier par fichier (`diff -r`).
- **Écarté** : rien ; refaire la comparaison si les profs mettent leurs dépôts à jour.

## 2026-12-11 — Plateau : polices, page de test et réglages provisoires

- **Besoin** : afficher le plateau avant que le `docker-compose.yml` de Bach existe.
- **Décision** :
  - polices de la charte (Cormorant Garamond, Nunito Sans) téléchargées une fois depuis le dépôt officiel
    `google/fonts`, rangées dans `game/front/fonts/` avec leur licence SIL OFL 1.1 (accord de Florian) ; format
    TTF variable, car aucun outil autorisé ne convertit en `.woff2` ;
  - page de test `game/front/index.html`, servie provisoirement depuis la racine du projet
    (`php -S` dans le conteneur `php:8.3-cli`) ; l'organisation définitive des fichiers servis sera fixée avec le
    Docker de Bach ;
  - réglages provisoires, regroupés dans un fichier de constantes : ordre des camps (rouge, bleu, vert, rose, dans le
    sens horaire depuis le haut-gauche) et cases sécurisées (les 4 cases de départ et les cases 13 × k + 8, règle
    classique), en attendant les décisions d'équipe sur les règles.
- **Pourquoi** : aucune police chargée depuis Google (RGPD), rien à installer, et chaque réglage se change en une
  ligne.
- **Écarté** : Google Fonts en ligne (adresse IP des joueurs transmise à Google) ; attendre Docker pour commencer.

## 2026-12-11 — Tour Nocturne : événement de jeu, pas thème d'affichage (proposition de Florian)

- **Besoin** : le plateau avait un bouton « Mode nuit » qui mélangeait le thème sombre du site et le Tour Nocturne.
- **Décision** (Florian ; règles à valider en équipe) :
  - le thème clair/sombre du site reste un simple réglage d'affichage (`prefers-color-scheme`) ;
  - le Tour Nocturne est un événement déclenché par le serveur, tous les 5 tours complets ou par la carte « Éclipse »
    (règles, section 6), pendant **2 tours** ;
  - pendant la nuit, chaque joueur ne voit **que ses propres personnages** ; les pions adverses et les **pièges sont
    cachés** (les règles actuelles parlent de pièges « rouges », donc visibles : à modifier) ; le Voleur reste
    immunisé contre les pièges ;
  - le serveur n'envoie jamais ce qui est caché (règle « information cachée ») ;
  - le bouton « Mode nuit » est retiré du plateau en attendant le vrai déclenchement par le serveur.
- **Pourquoi** : la nuit devient une vraie phase de jeu, tendue (on avance sans voir les dangers), et aucune triche
  possible par les outils du navigateur.
- **Écarté** : tout cacher, y compris ses propres pions (injouable) ; pièges visibles (règle actuelle, moins tendue).
