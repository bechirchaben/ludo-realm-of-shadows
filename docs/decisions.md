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

## 2026-12-13 — Ludo classique à 4 joueurs d'abord

- **Besoin** : Florian veut un vrai Ludo jouable en ligne avant les règles spéciales ; Bach et @OTCHO00 sont d'accord
  pour que le serveur et l'écran soient développés dans cette tâche.
- **Décision** :
  - exactement 4 joueurs ; 60 s pour tout le tour, puis la main passe sans coup automatique (l'équipe avait prévu 3 à
    4 joueurs et 45 s avec un coup automatique : **à valider en équipe**) ;
  - au troisième 6, les déplacements déjà faits pendant le tour sont gardés ;
  - la dernière case du couloir est la Zone de Victoire, au centre ; pas de blocage ni de bonus de capture ;
  - pas de compte pour l'instant : un jeton secret par joueur, donné quand il crée ou rejoint une partie avec un code ;
  - synchronisation par interrogation du serveur toutes les secondes ; le serveur contrôle le minuteur à chaque
    requête (pas de programme qui tourne en permanence) ;
  - les règles sont dans des classes PHP sans base ni réseau : les cartes, capacités et le Tour Nocturne s'y
    ajouteront.
- **Pourquoi** : simple, vérifiable, et possible avec les seules technologies du projet.
- **Écarté** : WebSocket (demande un serveur permanent en PHP, et le mode de synchronisation doit faire l'objet d'un
  ADR) ; attendre les comptes pour jouer.

## 2026-12-13 — De 2 à 4 joueurs, et c'est l'hôte qui lance

- **Besoin** : Florian a testé le jeu ; il fallait être exactement 4 et la partie démarrait toute seule.
- **Décision** (Florian) : une partie se joue de 2 à 4 joueurs. Celui qui l'a créée, l'hôte, la lance avec un bouton dès
  qu'ils sont 2 ; elle ne démarre plus jamais seule, même à 4. Remplace « exactement 4 joueurs » de la décision
  précédente. À deux, les camps sont face à face (rouge et vert) : les places sont données dans l'ordre 1, 3, 2, 4.
- **Pourquoi** : on peut jouer entre amis sans être au complet, et l'hôte attend qui il veut. Face à face, aucun des deux
  joueurs n'a l'autre juste derrière lui.
- **Écarté** : un démarrage automatique à 4 (l'hôte ne choisit plus le moment) ; le bouton « prêt » de chaque joueur
  (prévu par l'équipe, pas utile pour l'instant).
- **À valider en équipe** : le minimum de 2 joueurs (l'équipe avait prévu 3 à 4).

## 2026-12-13 — Arrivée comme aux petits chevaux

- **Besoin** : Florian a testé le jeu ; on entrait dans le couloir d'arrivée et on y avançait avec n'importe quelle face.
- **Décision** (Florian) : il faut le nombre exact pour entrer, sur la case 1 ; avec trop de points, le personnage va
  jusque devant l'entrée puis recule du reste. Dans le couloir, il avance d'une case à la fois avec le numéro de la case
  suivante (2, 3, 4, 5), puis 6 pour être arrivé. S'il ne peut pas bouger, le joueur joue un autre personnage ou passe.
- **Juste devant l'entrée** (précisé par Florian) : un 1 fait entrer ; toute autre face fait reculer d'autant, par exemple
  de 5 cases avec un 5. Le joueur peut jouer un autre personnage s'il en a un ; sinon il est obligé de reculer.
- **Pourquoi** : c'est la règle connue en France ; la fin de partie est plus tendue.
- **Conséquence** : les parties sont plus longues (la durée cible est de 20 à 30 minutes, voir `docs/identite.md`).

## 2026-12-13 — Plateau de 56 cases, comme aux petits chevaux

- **Besoin** : Florian a comparé le jeu à un vrai plateau (photo) ; il manquait la case de chaque angle intérieur, que le
  personnage sautait en diagonale.
- **Décision** (Florian) : 4 cases d'angle en plus, soit un circuit de 56 cases au lieu de 52. Elles prennent les coins de
  la grande zone centrale. Chaque couloir a maintenant une vraie case 6, l'arrivée, où se rangent les personnages
  arrivés. Les départs et les étoiles ne bougent pas
  à l'écran ; leurs numéros changent (une étoile est à 9 cases du départ, au lieu de 8).
- **Base de données** : nouvelle migration. Les personnages des parties déjà commencées restent sur la même case du
  plateau (ancien `progress` p → p + partie entière de (p + 8) / 13). L'historique de ces parties n'est pas converti.
- **Dessin** (Florian, choisi sur images) : les couloirs sont plus larges que les autres cases, comme sur la
  photo. Le centre reste ainsi un grand pavé aux 4 couleurs, sans rien prendre aux écuries. Le plateau est aussi plus
  grand à l'écran. Écartés : un centre d'une seule case (trop petit), des cases d'angle prises dans les écuries.
- **Pourquoi** : le plateau que tout le monde connaît en France ; plus aucun saut en diagonale.
- **Remplace** le plateau de 52 cases des décisions précédentes.

## 2026-12-28 — Compléter le framework SASS, puis l'utiliser dans tout le jeu

- **Besoin** (Florian, responsable du framework SASS) : le framework SASS était très petit (couleurs, typographie,
  bouton, menu, chargement, conteneur) ; le jeu avait refait lui-même des outils génériques (panneau, champ de saisie,
  contour de focus, fenêtres). Florian veut que le jeu utilise **le framework SASS** pour tout ce qui est générique.
- **Décision** : branche `feat/framework-sass-amelioration`, en deux étapes testées l'une après l'autre :
  1. compléter le framework (réglages communs, mixins, grille, composants génériques, guide de style), sans mot du jeu ;
  2. réécrire les styles du jeu pour qu'ils utilisent ces outils ; les styles du jeu ne gardent que ce qui est propre
     au jeu (plateau, pions, camps, cartes du jeu).
- **Pourquoi** : le sujet demande un framework SASS réutilisable (grille, mixins, composants) **utilisé** par le jeu ;
  à l'oral, Florian doit pouvoir le montrer et l'expliquer.
- **Condition** : l'apparence du jeu reste la même (photos avant/après), accessibilité AA gardée. Florian relit ensuite
  la liste des changements (`framework-sass/CHANGELOG.md`, partie « Non publié »).
- **Trois changements visibles acceptés pour l'étape 2** (Florian, 28/12/2026) : les champs de saisie prennent le style de
  champ prévu par la charte : bord de 2 px de couleur `--text-secondary`, remplissage 0,5rem × 0,75rem (avant : bord de
  1 px plus pâle et remplissage plus petit, à cause d'un sélecteur trop fort) ; les boutons à contour ont la
  même hauteur que les boutons pleins ; un champ en erreur garde un bord de la couleur du texte (pas le rouge du
  framework, absent de la charte), l'erreur étant déjà signalée par « ⚠ » et le message.

## 2026-12-28 — Contour du focus noir le jour, blanc la nuit

- **Besoin** (Florian) : même seul, le contour violet du Tab ne se voyait pas assez.
- **Décision** : contour noir en thème clair, blanc en thème sombre (12,8:1 au moins partout). Sur le plateau de nuit,
  il est blanc même si le site est en clair. Épaisseur (3 px) et écart (2 px) inchangés.
- Le contour se distingue de la marque d'un piège par la forme (tour complet de la case, angles vifs, liseré) et non
  par la couleur. Si besoin plus tard : marque du piège en ambre (`--trap`).

## 2026-12-28 — Le gros trait violet est réservé au focus clavier

- **Besoin** (Florian) : le contour du focus (Tab) est violet et fait 3 px. Plusieurs états avaient le même cadre
  (« Alice (vous) », « À vous de jouer », pouvoir ou carte prêts, carte ou pouvoir ouvert). En faisant Tab, on croyait
  être sur le joueur alors qu'on était sur le dé.
- **Choix écarté** : changer la couleur du focus. Rouge, bleu, vert et rose (camps), orange (pièges) et violet sont
  déjà pris ; le noir ressemblerait au contour des pièges sur le plateau.
- **Décision** : un trait violet net et épais ne sert plus qu'au focus. Les états ont un cadre fin ; le joueur actif et
  l'élément ouvert prennent le fond `--safe` (violet très clair). L'état reste écrit (badge « ▶ À vous », titre, statut,
  choix affichés). En contraste élevé, où les fonds disparaissent, ces états ont un bord double de 3 px.
- Reste hors de cette règle, pour l'instant : la liste de choix (bord violet 2 px) et les cartes de la fenêtre du Vol.

## 2026-12-28 — Écran large : la page défile, le plateau reste visible

- **Besoin** (Florian) : sur ordinateur, les colonnes de côté avaient leur propre barre de défilement. Au clavier (Tab),
  on n'arrivait pas à faire descendre la colonne de droite jusqu'aux pouvoirs des héros (problème RGAA).
- **Décision** : plus de défilement à l'intérieur des colonnes. C'est la page entière qui défile (molette ou Tab) ; le
  plateau reste fixe au milieu de l'écran (toujours visible), et les colonnes de gauche (joueurs, journal, aides) et de
  droite (tour, dé, cartes, pouvoirs, Quitter) montent et descendent autour de lui. Rien ne change sur téléphone.

## 2026-12-20 — Recharge des pouvoirs, Vol à la main pleine

- **Besoin** (Florian) : certains pouvoirs sont trop forts s'ils servent à chaque tour (l'Échange à 10 cases surtout) ; le
  Vol était impossible avec une main pleine.
- **Décisions de Florian** (20/12/2026, **à valider par Bach et @OTCHO00**) : recharge de 3 tours pour le Mage et le
  Voleur, 2 pour le Chevalier, aucune pour le Cheval, avec un compteur sur la tuile du héros ; Vol permis avec une main
  pleine, en choisissant de jeter la carte volée ou de l'échanger contre une de ses cartes. Détails proposés par l'agent
  principal et acceptés **avant** le code : compteur qui baisse au début de chacun de ses tours (tour sauté compris, tour
  en plus du Sprint double non), même recharge jour et nuit, compteurs visibles de tous, choix du Vol avant de lancer, carte
  volée jetée si le temps finit, carte jetée cachée aux autres.
- **Écarté pour l'instant** : les cartes du Paquet Sombre (5 idées proposées, mises de côté par Florian).

## 2026-12-19 — Tour Nocturne, partie 5a

- **Besoin** (Florian) : la section 6 du PDF (nuit tous les 5 tours, 2 tours, Voleur invisible et plus rapide) avec sa
  version du 11/12 (chacun ne voit que ses héros).
- **Décisions de Florian** (19/12/2026, **à valider par Bach et @OTCHO00**) : en deux parties (5a : la nuit ; 5b : Paquet
  Sombre, Éclipse, pièges de la nuit) ; 5 tours de jour puis 2 de nuit, en boucle ; la nuit, un blocage adverse ne bloque
  pas ; capture surprise ; pouvoirs et cartes visant un héros adverse impossibles la nuit ; Coup de bouclier **à
  l'aveugle** (idée de Florian : toujours permis, devant ou derrière au choix, un seul héros repoussé, tiré au hasard,
  protégé = raté, et le Chevalier ne sait jamais s'il a touché) ; Voleur +2 cases la nuit ; on voit toujours les écuries,
  les arrivées, les lancers et les cartes jouées.
- **Choix de l'agent principal, confirmés par Florian le 20/12/2026** : pas de bonus du Voleur avec un Dé pipé (même
  logique que le trot) ; la nuit, on peut poser un piège là où se cache peut-être un adversaire (sinon la liste des cases
  le révélerait). L'adversaire déjà sur la case ne le déclenche pas : il faut s'y arrêter après un lancer.
- **Pourquoi** : la nuit devient risquée sans que le serveur envoie jamais une position cachée.
- **Code** : la nuit, le serveur prépare une version de chaque événement par joueur, rangée dans `actions.secret`
  (`views`) ; la colonne `data` ne garde que la plus cachée. La migration `20261219_1800_night_clock.sql` écrit en dur
  5 jours et 2 nuits (cycle de 7) dans ses contraintes : changer `GameRules::DAY_ROUNDS` ou `NIGHT_ROUNDS` demande une
  nouvelle migration.
- **Limite connue** : le serveur n'envoie jamais une position cachée, mais on peut parfois la **déduire** (positions
  connues à la tombée de la nuit, lancers visibles, trajets prévisibles sans blocage). Exemple : Bob n'a qu'un héros sur
  le circuit, en case 20, et fait 3 : il est en 23. À trancher avec Florian (par exemple cacher la face la nuit).
- **Écarté** : tout faire d'un coup ; blocages qui bloquent la nuit (le refus révélerait l'adversaire) ; pouvoirs à
  l'aveugle avec liste de cibles ; pas de capture la nuit ; une seule nuit par partie.

## 2026-12-19 — Pas de trot avec le Dé pipé

- **Besoin** (Florian) : avec le Dé pipé, on choisit exactement de combien on avance ; le trot du Cheval l'empêchait
  d'avancer d'une seule case.
- **Décision** (Florian, 19/12/2026, **à valider par Bach et @OTCHO00**) : quand la face vient d'un Dé pipé, le Cheval
  ne trotte pas et avance exactement du chiffre choisi. Avec un vrai lancer, rien ne change.
- **Remplace** : `docs/api.md`, règle 19 (« le trot s'applique à la face choisie », étape 3).
- **Code** : le tour retient que la face est pipée (`Turn::$faceLoaded`, colonne `turn_face_loaded`, migration
  `20261219_1200_turn_face_loaded.sql`) ; au déplacement, le serveur interdit alors le trot.

## 2026-12-18 — Pièges (étape 4)

- **Besoin** (Florian) : ajouter les cartes pièges du PDF (Fosse piégée, Case à pics).
- **Décisions de Florian** (18/12/2026, **à valider par Bach et @OTCHO00**) : 2 exemplaires de chaque (paquet de 15) ;
  un piège ne se déclenche que si un **adversaire s'arrête pile dessus** après un lancer ; seul le poseur le voit ; pas
  sur une étoile ni un départ ; la Fosse arrête le tour (sans relance) **et** fait sauter le suivant ; la Case à pics fait
  reculer de 5 **sans capture** et laisse la relance ; une arrivée par recul ou Échange ne déclenche rien ; le Voleur
  ne déclenche pas les pièges ; la Protection du Mage et le Saut du Cheval ne les concernent pas ; un piège déclenché va
  à la défausse, ceux d'un joueur parti ou classé disparaissent.
- **Case déjà piégée par un autre** : la pose est refusée ; Florian accepte que le joueur apprenne ainsi où est ce piège
  (« la probabilité est faible »). La liste des cases permises ne retire jamais les pièges des autres, sinon elle les
  révélerait tous dans le navigateur.
- **Écarté** : remplacer le piège déjà posé (proposé, non retenu) ; déclencher en passant dessus.

## 2026-12-18 — Présentation des cartes et des pouvoirs

- **Besoin** (Florian, zone styles) : comprendre d'un coup d'œil ses cartes, ses pouvoirs disponibles, et les cartes
  qu'un adversaire lui a jouées pendant son attente.
- **Décision** : sans changer aucune règle ni le contrat d'API. Colonne d'action à droite du plateau (tour et dé, puis
  paquet et main, puis « Pouvoirs des héros ») ; joueurs, journal et aides à gauche (Florian a préféré ce sens après
  l'essai, le 18/12/2026). Les cartes en main deviennent de vraies cartes
  jouables d'un clic ; les pouvoirs, une tuile par héros, en couleur si disponibles, en gris avec la raison écrite sinon.
  Les **cartes d'attaque** (Lancer maudit, Poussée de force, et le Vol à la tire du Voleur) sont résumées dans une
  fenêtre au début du tour du joueur visé, une seule fois ; le journal les annonce toujours tout de suite. Le minuteur
  de 60 s continue pendant la fenêtre.
- **Pourquoi** : en jouant, Florian a pris 5 boutons pour 5 cartes et n'a pas compris pourquoi un pouvoir manquait.
- **Écarté** : le nom « cartes pièges », pour ne pas confondre avec les pièges du plateau (étape 4) ; cacher les
  pouvoirs indisponibles (on ne saurait plus pourquoi ils manquent).

## 2026-12-17 — Cartes Jour (étape 3)

- **Besoin** (Florian) : ajouter les cartes Jour et le Vol à la tire du Voleur.
- **Décisions de Florian** (17/12/2026, **à valider par Bach et @OTCHO00**) : pioche **automatique** au début du tour ; la
  Poussée de force suit la règle du Coup de bouclier (le repoussé capture) au lieu de D35 ; le Dé pipé **annule** un Lancer
  maudit. Rangement : un fichier PHP par carte (nom anglais, nom français et effet en commentaire au début), une seule
  liste `cardList.js` côté écran.
- **Repris des propositions** : 2 cartes au départ, main de 4 (D11), défausse mélangée (D12), carte avant le lancer (D7),
  Dé pipé sans relance (D32), Sprint double (D33), Lancer maudit arrondi en dessous (D34), vol au hasard à 4 cases (D29),
  carte en plus après une capture (texte officiel).
- **Précisions du backend** (validées par l'agent principal) : l'hôte reçoit ses 2 cartes de départ puis pioche pour son
  premier tour, comme chacun ; une malédiction reste tant que le joueur n'a pas lancé ; le vol est permis sur la case du
  Voleur (« 4 cases ou moins ») ; aucun événement quand rien n'est pioché.
- **Changement** (Florian, 18/12/2026, après essai) : un joueur classé met sa main dans la défausse, comme un joueur qui
  part ; sinon ses cartes sortent du jeu et le paquet peut se vider. Et les boutons des cartes et des pouvoirs sont
  regroupés par carte ou par héros (titre, puis les cibles), car un bouton par cible faisait croire à des cartes en trop.
- **Paquet de l'étape 3** : 11 cartes (D31 sans les pièges ni Éclipse, qui arrivent aux étapes 4 et 5).
- **Information cachée** (règle d'équipe 4) : la main et les cartes piochées ou volées ne sont envoyées qu'au joueur
  concerné, y compris dans les événements.

## 2026-12-17 — Pouvoirs des héros (étape 2)

- **Besoin** (Florian) : ajouter les pouvoirs actifs des héros (règles officielles de l'équipe, section 2).
- **Décisions de Florian** (17/12/2026, **à valider par Bach et @OTCHO00**) :
  - un pouvoir par tour ; Coup de bouclier et Échange **avant le premier lancer** ; le Saut du Cheval se choisit en le
    déplaçant, quand un blocage adverse le gêne (on sait alors s'il sert) ;
  - Protection arcanique **seulement quand le Mage est sur une case protégée** (texte officiel) ;
  - Coup de bouclier : le repoussé **capture** ceux qui sont sur sa case d'arrivée, comme par un déplacement ; sur une case
    protégée, personne n'est capturé. Le texte officiel renvoyait les deux personnages à l'écurie.
- **Précisions de l'agent principal** : le repoussé ne recule jamais derrière sa case de départ (D35) ; l'Échange ne peut
  faire passer personne derrière sa case de départ (sinon un Mage qui recule de 4 cases se retrouverait près de
  l'arrivée) ; pas de relance après une capture par un Coup de bouclier. Le serveur envoie les pouvoirs permis avec leurs
  cibles et leur résultat (`turn.powers`), comme pour les déplacements.
- **Reporté** : Vol à la tire du Voleur (étape 3, il faut des cartes) ; saut des pièges (étape 4).
- **Changement** (Florian, 17/12/2026, après essai) : portée de l'Échange **10 cases au lieu de 6** (D27 et le texte
  officiel disaient 6). Pourquoi : à 6, un adversaire qui fait 6 juste derrière rattrape trop souvent le Mage ; à 10, le Mage
  peut se mettre hors de portée. Les règles officielles (PDF) seront à corriger.

## 2026-12-14 — Règles du jeu en 5 étapes, d'abord les traits des héros

- **Besoin** (Florian) : le Ludo classique fonctionne, on ajoute maintenant les règles de l'équipe.
- **Décision** : on part des réponses proposées dans « Règles du jeu : décisions à trancher » (**à valider par Bach et @OTCHO00**),
  sauf ce que Florian a déjà choisi autrement (arrivée des petits chevaux, 2 à 4 joueurs, 60 s, nuit où l'on ne voit que ses
  pions). Étapes : traits des héros, pouvoirs, cartes, pièges, Tour Nocturne. Florian teste après chacune. Les règles en vigueur
  sont dans `docs/regles.md`.
- **Précisions ajoutées à l'étape 1** : le Chevalier attaqué sans 6 partage la case avec l'arrivant ; le trot du Cheval est perdu s'il
  mène à un blocage ou dans le couloir ; un 6 qui capture ne donne qu'une relance.
- **Le serveur envoie les déplacements permis avec leur arrivée** (`turn.moves`, à la place de `movablePawns`) : l'écran les
  affiche au lieu de recopier les règles en JavaScript, qui finiraient par être différentes.
- **Écarté** : interdire de s'arrêter sur un Chevalier (il deviendrait un mur à lui seul, comme un blocage).

## 2026-12-14 — Réécrire l'écran du jeu avec le framework JS

- **Besoin** (Florian, sujet) : le jeu doit vraiment fonctionner avec le framework JS. Il n'en utilisait qu'une fonction,
  `generateStructure`.
- **Décision** : chaque écran et chaque panneau devient un composant. Pendant une partie, un seul état partagé (store) dit ce
  qu'il faut afficher : la synchronisation et la file d'événements le remplissent, les composants le lisent. Personne d'autre ne
  modifie la page.
- **Ce qui ne change pas** : l'écran, les textes, les classes CSS, les adresses de l'API et les modules de calcul
  (synchronisation, trajets des pions, messages), qui ne connaissent pas la page.
- **En trois lots**, le jeu restant jouable après chacun : l'accueil et l'appel au serveur ; l'écran de partie et ses
  panneaux ; le plateau, le plus délicat à cause des animations.
- **Écarté** : tout réécrire d'un coup (erreurs difficiles à retrouver) ; un routeur (deux écrans choisis par la session, pas par
  l'adresse).

## 2026-12-14 — Compléter le framework JS, puis l'utiliser dans le jeu

- **Besoin** (Florian) : le jeu doit fonctionner **avec** les frameworks du projet. Or il n'utilisait du framework JS que
  `generateStructure` : le reste de l'écran était mis à jour à la main.
- **Décision** : construire ce que demandent la note du prof (`framework-js/src/architecture.md`) et la partie B3 du sujet :
  composants, état local, DOM virtuel avec comparaison, cycle de vie, état partagé, routeur avec paramètres et accès
  réservés, client HTTP, vérification des propriétés. Puis réécrire les écrans du jeu avec ces composants.
- **En deux étapes**, chacune testée et validée : d'abord le framework seul, sans changer le jeu ; ensuite le jeu.
- **À faire relire par @OTCHO00**, responsable du framework JS.

## 2026-12-14 — Quitter et relancer une partie

- **Besoin** (Florian) : pouvoir partir en cours de partie sans bloquer les autres, et rejouer ensemble à la fin.
- **Quitter** : bouton en bas à droite, avec la question « Voulez-vous vraiment quitter la partie ? ». À deux, celui qui
  reste gagne. À trois ou quatre, la partie continue : les personnages du joueur parti sont retirés et il prend la
  dernière place libre. Dans la salle d'attente, sa place se libère et l'hôte suivant est le plus ancien arrivé.
- **Relancer** : à la fin seulement, pour que personne n'efface une partie en cours. Le premier qui clique ouvre une
  nouvelle salle d'attente, les autres y entrent en cliquant aussi.
- **Pourquoi ne pas remettre d'office tous les joueurs** : celui qui a fermé sa page ferait attendre les autres 60 s à chaque
  tour.
- **Conséquence** : une partie en attente que tout le monde a quittée est supprimée de la base.

## 2026-12-13 — Trois ajouts au framework PHP

- **Besoin** : l'API du jeu demande des adresses avec paramètres, une base de données et des erreurs en JSON.
- **Décision** (accord de Florian) : le framework PHP reçoit trois outils génériques : routes avec paramètres
  (`/games/{id}`), connexion PDO avec requêtes préparées, réponses d'erreur JSON sans détail technique. Pour que le jeu puisse s'en
  servir, le routeur est devenu réglable : fichiers de routes, espace de noms et fabrique de contrôleurs donnés par
  l'application, méthode `dispatch()`. Sans réglage, il se comporte comme avant.
- **Pourquoi** : ce sont les manques relevés à l'analyse ; ils servent à n'importe quelle application.
- **Écarté** : les écrire dans `game/api/` (le jeu n'utiliserait alors pas vraiment le framework).

## 2026-12-13 — Docker : reprise du TP de Florian dans `framework-docker/`

- **Besoin** : lancer le jeu (serveur web, PHP, PostgreSQL) en une commande, alors que `docker-compose.yml` n'existe
  pas encore.
- **Décision** (Florian) : copier la partie Docker de son TP « Docker projet vidéo » dans `framework-docker/` et
  l'adapter : 1 Nginx et 1 PHP au lieu de 2, PostgreSQL au lieu de MySQL, Dart Sass au lieu de Node, et un service
  `init` qui prépare l'autoload, les styles et la base. L'original n'est pas modifié. Remplace l'idée d'un script
  provisoire dans `scripts/`.
- **Pourquoi** : base déjà comprise et testée par Florian ; même commande pour toute l'équipe, compilation Sass
  comprise.
- **Écarté** : l'application Laravel du TP (Laravel et Tailwind sont interdits par le sujet) et son `.env` (mots de
  passe). **À voir avec Bach** : garder ce dossier, ou en faire le `docker-compose.yml` de la racine avec n8n.

## 2026-12-29 — Le serveur du jeu utilise les outils du framework PHP

- **Besoin** (Florian) : le jeu doit se servir du framework PHP amélioré, pas d'outils écrits à côté.
- **Décision** : le conteneur du framework fabrique les contrôleurs (`Services.php` lui dit seulement comment ouvrir la
  base, au premier besoin, et quel hasard donner aux cartes). La connexion et les migrations viennent du framework ;
  `game/api/bin/migrate.php` reste un relais, pour ne pas changer le Docker. Les requêtes simples passent par le
  constructeur de requêtes.
- **Gardé en SQL écrit à la main** : création de la partie (`ON CONFLICT`), verrous (`FOR UPDATE`), chargement avec
  jointure, `save()` avec le verrouillage optimiste (`games.version`), dates `now()` de la base. Le constructeur de
  requêtes ne sait pas les écrire, et ces requêtes protègent la partie.
- **Écarté pour l'instant** : `Repository` (les dépôts du jeu touchent plusieurs tables, ses méthodes ne serviraient
  pas) et `PlayerAuth` en middleware (la `Request` du framework ne peut pas transmettre le joueur au contrôleur : il
  faudrait d'abord modifier le framework, puis les 5 contrôleurs).
- **Règle** : le conteneur partage chaque objet pendant la requête ; un service du jeu ne doit garder aucun état.
