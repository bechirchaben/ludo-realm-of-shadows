# Suivi du projet

Dernière mise à jour : 18 décembre 2026 (sprint 1).

## Avancement du plan

| # | Étape | État |
|---|---|---|
| 0 | Mise en place (méthode, agents, documents) | Fait (pas encore fusionné dans `main`) |
| 1 | Frameworks fournis dans le dépôt | Fait (pas encore fusionné dans `main`) |
| 2 | Lancement Docker | Fait pour le jeu (`framework-docker/`, 13/12/2026) ; n8n à ajouter, emplacement à valider par Bach |
| 3 | Framework SASS v0.1.0 + charte | En cours — framework complété et utilisé par tout le jeu le 28/12/2026 (réglages, mixins, grille, 8 composants, utilitaires, guide de style) ; reste : tag `sass-v0.1.0` |
| 4 | Frameworks PHP et JS v0.1.0 | En cours — PHP : routes avec paramètres, PDO et erreurs JSON faits ; défauts d'origine corrigés, conteneur, middlewares, événements, constructeur de requêtes, classes de données, migrations et CLI ajoutés le 29/12/2026 ; le jeu les utilise depuis le 29/12/2026 (étape 3) ; reste : tag |
| 5 | Comptes | À faire |
| 6 | Salon et salle d'attente | En partie — créer, rejoindre par code, salle d'attente, lancement par l'hôte, quitter, relancer ; reste : parties publiques, « prêt » |
| 7 | Partie : tour, dé, déplacement, capture | Fait pour le Ludo classique de 2 à 4 joueurs (13/12/2026) |
| 8 | Cartes, capacités, Tour Nocturne | En cours — 5 étapes (`docs/regles.md`) ; étapes 1 (traits, blocage), 2 (pouvoirs) et 3 (cartes Jour) faites, à valider en équipe |
| 9 | Fin de partie, rejeu, classement, profil | À faire |
| 10 | Chat, modération no code, IA | À faire |
| 11 | Accessibilité et finitions, demo-app | À faire |

Critères de validation de chaque étape : voir `docs/architecture.md`.

## Tâches en cours (réservation des fichiers)

Tenu par l'agent principal (règle : `CLAUDE.md`, section 5). Un fichier ne peut apparaître que dans une seule ligne.

| Agent | Objectif | Fichiers réservés |
|---|---|---|
| — | Aucune tâche en cours | — |

## Ce qui fonctionne

- **Framework SASS complété** (28/12/2026, branche `feat/framework-sass-amelioration`, demande de Florian) : réglages
  configurables (espacements, arrondis, ombres, durées, focus, plans), fonctions et mixins, grille de 12 colonnes et
  grille automatique, `stack` / `cluster` / `sidebar-layout`, composants `panel`, `form-field`, `dialog`, `alert`,
  `badge`, `avatar`, `tabs`, `option-list`, variantes de bouton, utilitaires, guide de style refait. Détail :
  `framework-sass/CHANGELOG.md`. Vérifié : compilation sans avertissement, guide dans Edge (contrastes AA, clavier,
  360 et 1366 px), relecture indépendante, styles calculés du jeu identiques avant/après (28 situations).
  **Étape 2 faite le même jour** : les styles du jeu passent par le framework (configuration `@use … with`, fichier
  `game/front/styles/abstracts/_framework.scss`) pour les panneaux, champs, fenêtres, boutons, badges, tailles d'écran,
  focus et mouvement réduit ; ils ne gardent que ce qui est propre au jeu. Seuls changements visibles (acceptés par
  Florian) : champs au style de la charte, boutons à contour de même hauteur que les boutons pleins.
- **Nettoyage général** (29/12/2026) : tour de vérification des 3 frameworks et du jeu, puis corrections sans changer les
  règles ni l'API : boutons qui ne restent plus bloqués si un affichage échoue, « Plus que 1 seconde. », bouton « Fermer »
  de la nuit, focus d'un pouvoir prêt, une lecture de la partie au lieu de deux à chaque mise à jour, code mort retiré,
  doublons mis en commun, variables du framework SASS dans les styles du jeu, documentation à jour, CI qui lance aussi
  les contrôles des règles. Les frameworks n'ont pas changé.
- **Framework PHP, étape 3** (29/12/2026) : le serveur du jeu utilise le conteneur du framework (`game/api/src/Services.php`
  remplace `ControllerFactory`), `Database::fromEnvironment()`, le `Migrator` du framework (`bin/migrate.php` reste un
  relais pour Docker) et le constructeur de requêtes pour les requêtes simples. Règles et réponses de l'API inchangées.
- **Framework PHP, étape 2b** (29/12/2026) : constructeur de requêtes (`$db->table(...)`, valeurs liées, noms et
  opérateurs vérifiés, `update`/`delete` sans `where` refusés), `Repository` abstrait, `Migrator` générique compatible avec
  celui du jeu, commande `php framework-php/bin/console` (`migrate`, `make:migration`, `routes`, `help`). Contrôles sur
  SQLite (relancés par la CI) et PostgreSQL (à la main).
- **Framework PHP, étape 2a** (29/12/2026) : conteneur d'injection (Reflection, instances partagées, erreurs claires
  dont la dépendance circulaire), middlewares (chaîne globale et clé `"middlewares"` par route), répartiteur d'événements ;
  exemple dans `framework-php/src/index.php` ; contrôles `framework-php/tests/run.php` (40).
- **Framework PHP, défauts d'origine corrigés** (29/12/2026, branche `feat/framework-php-amelioration`) : `strict_types`
  partout ; erreurs au format JSON unique (aussi `Router::main()` et l'exemple `src/index.php`), jamais de message interne au
  client ; `Request` robuste ; exemples de contacts en 415/422/404, nom de fichier aléatoire, identifiant vérifié, dossier
  0750 ; `.htaccess` qui interdit `config/`, `var/`, `src/`… Le jeu ne change pas (299 et 107 contrôles). Non vérifié :
  `.htaccess` sous Apache.
- **Contour du focus noir le jour, blanc la nuit** (28/12/2026, RGAA, demande de Florian) : blanc aussi sur le plateau
  de nuit ; 12,8:1 au moins partout.
- **Le gros trait violet ne sert plus qu'au focus** (28/12/2026, RGAA, demande de Florian) : « Alice (vous) », « À vous
  de jouer », pouvoirs et cartes prêts ou ouverts ont un cadre fin (fond `--safe` si actif ou ouvert ; bord double en
  contraste élevé), pour ne plus être confondus avec le contour du Tab.
- **Écran large sans défilement interne** (28/12/2026, RGAA, demande de Florian) : la page défile, le plateau reste
  visible (collant) ; au clavier, Tab atteint les pouvoirs des héros et « Quitter la partie », chaque élément restant
  visible. L'aide du plateau et « Quitter » sont à la fin de la colonne de droite. Téléphone inchangé.

- **Recharge des pouvoirs et Vol à la main pleine** (20/12/2026, décisions de Florian, à valider par Bach et @OTCHO00) :
  Échange du Mage 3 tours, Coup de bouclier 2 tours, Vol 3 tours, Saut du Cheval sans limite ; tuile assombrie avec
  compteur, compteurs des autres dans la liste des joueurs. Vol avec 4 cartes : on voit la carte volée et on choisit
  (la jeter, ou la garder en jetant une des siennes) avant de lancer ; temps écoulé = carte volée à la défausse.
  Vérifié : 299 contrôles des règles, 107 de l'API, contrôles de l'écran, relecture indépendante (aucune fuite),
  2 vraies parties sur le serveur Docker (1 499 actions, 561 comparaisons écran/serveur, 0 écart, consoles vides)
  et un essai du temps écoulé. Non vérifié : vrai lecteur d'écran, vrai téléphone.
- **Règles maison, étape 5a : Tour Nocturne** (19-20/12/2026, décisions de Florian, à valider par Bach et @OTCHO00) :
  5 tours complets de jour puis 2 de nuit, en boucle ; la nuit, chacun ne voit que ses héros sur le circuit et dans les
  couloirs (le serveur n'envoie jamais les positions adverses : une version de chaque événement par joueur dans
  `actions.secret`) ; blocages adverses qui ne bloquent pas, capture surprise, pouvoirs et cartes visant un adversaire
  impossibles, Coup de bouclier à l'aveugle (devant ou derrière, sans savoir si on touche), Voleur +2 cases ; plateau
  sombre néon, compteur, annonce « La nuit tombe ». Migration `20261219_1800_night_clock.sql`. Vérifié : 283 contrôles
  des règles, 102 contrôles de l'API, contrôles de l'écran, relecture avec un oracle indépendant (180 parties, plus d'un
  million de demandes comparées, aucune fuite), vraies parties sur Docker (3 631 actions, 50 nuits : chaque écran égal à
  sa vue du serveur, aucune position cachée dans le JSON reçu ni dans la page, consoles vides). Pas vérifié : vrai
  lecteur d'écran, vrai téléphone. Limite connue : une position cachée peut parfois se déduire (voir `docs/decisions.md`).
- **Règles maison, étape 4 : pièges** (18/12/2026, décisions de Florian, à valider par Bach et @OTCHO00) : cartes Fosse
  piégée et Case à pics (×2 chacune, paquet de 15) posées sur une case du plateau, visibles seulement par leur poseur ;
  déclenchées quand un adversaire s'y arrête après un lancer (pas le Voleur) ; la Fosse arrête le tour et fait sauter le
  suivant, la Case à pics fait reculer de 5 sans capture. Migration `20261218_1200_traps.sql`. Vérifié : 248 contrôles des
  règles (dont des simulations qui comparent la vue de chaque joueur avec et sans les pièges des autres), 95 contrôles de
  l'API, contrôles de l'écran, essais Edge (pose à la souris et au clavier, refus, fenêtre de la victime, recul après
  « J'ai compris »), relecture avec un contrôle indépendant sur 40 000 positions sans écart, vraie partie à 3 joueurs
  (pièges posés et déclenchés, écrans d'accord, consoles vides). Pas vérifié : lecteur d'écran réel, vrai téléphone.
  Sur le plateau, mes pièges barrent toute la case (contour, croix, image de la fosse ou des pics au centre), à la
  demande de Florian, qui l'a essayé le 18/12/2026.
  Animation du héros piégé (19/12/2026, idée de Florian) : dans la Fosse il rétrécit et s'enfonce puis remonte,
  sonné ; sur la Case à pics il tremble avec un éclair ambre puis recule. Chez la victime, elle se joue après « J'ai
  compris » ; en mode « moins d'animations », la case clignote seulement. Vérifié : contrôles de l'écran, essais Edge
  sur le faux serveur (26 points, victime et autre joueur, mode réduit, onglet caché), relecture OK avec réserves
  corrigées. Pas vérifié : thème nuit et téléphone en photo, vraie partie complète.
- **Règles maison, étape 3 : cartes Jour et Vol à la tire** (18/12/2026, demande de Florian, à valider par Bach et
  @OTCHO00) : paquet de 11 cartes (Dé pipé, Sprint double, Lancer maudit, Poussée de force), 2 cartes au départ, pioche
  automatique, main de 4, une carte par tour avant le lancer, Vol à la tire du Voleur (`docs/regles.md`). Un fichier PHP
  par carte (`game/api/src/Rules/Cards/`), une liste `game/front/src/cards/cardList.js`. Les mains restent secrètes
  (colonne `actions.secret`, filtrée par joueur). Migration `20261217_1800_day_cards.sql`. Vérifié : règles (221
  contrôles, dont 450 parties simulées avec cartes et pouvoirs), API (90, dont l'information cachée), écran (`npm test`,
  essais dans Edge), relecture avec 100 000 positions tirées au hasard sans écart et sans fuite trouvée, vraie partie
  complète à 3 joueurs (1 366 actions : 135 Dés pipés, 16 Sprints doubles, 46 Lancers maudits, 62 Poussées, 14 vols),
  écrans toujours d'accord, consoles vides. Puis (18/12/2026, après l'essai de Florian) : main d'un joueur classé mise
  à la défausse, boutons regroupés par carte et par héros ; revérifié (222 contrôles, API 90, partie à 4 joueurs de
  2 520 actions). Pas vérifié : Firefox, Safari, vrai téléphone, lecteur d'écran. Puis (19/12/2026, demande de Florian) :
  avec un Dé pipé, le Cheval ne trotte plus (migration `20261219_1200_turn_face_loaded.sql`) ; vérifié par les
  contrôles des règles et de l'API, et une relecture.
- **Nouvelle présentation des cartes et des pouvoirs** (18/12/2026, idée de Florian, sans changer aucune règle) : colonne
  d'action à droite du plateau (tour et dé, paquet et main, « Pouvoirs des héros »), joueurs et journal à gauche ; vraies cartes
  jouables d'un clic avec animation de pioche ; une tuile par héros, grisée avec la raison écrite quand le pouvoir est
  indisponible ; fenêtre « Vous avez été touché ! » qui résume les **cartes d'attaque** (Lancer maudit, Poussée de
  force, Vol à la tire) au début du tour du joueur visé, une seule fois. Vérifié : npm test (222 contrôles du jeu),
  essais Edge sur faux serveur (fenêtre, clavier, Échap, focus, mouvement réduit, contrastes jour et nuit), relecture,
  vraie partie à 3 joueurs (1 899 actions, 169 attaques montrées au bon joueur pendant son tour, rien de remontré après
  rechargement, consoles vides). Pas vérifié : lecteur d'écran réel, onglet caché longtemps, vrai téléphone.
- **Règles maison, étape 2 : pouvoirs des héros** (17/12/2026, demande de Florian, à valider par Bach et @OTCHO00) :
  Saut d'obstacle du Cheval, Coup de bouclier du Chevalier, Échange téléporté (portée 10 cases) et Protection arcanique du Mage, un pouvoir
  par tour (`docs/regles.md`). Le serveur envoie les pouvoirs permis avec leurs cibles (`turn.powers`) ; l'écran propose
  un bouton par cible, montre l'aperçu, et une étincelle sur les héros protégés. Nouvelle migration
  `20261217_1200_turn_powers.sql`. Vérifié : règles (168 contrôles, dont 600 parties simulées avec pouvoirs), API (82),
  écran (`npm test`, essais dans Edge), relecture avec 150 000 positions tirées au hasard sans écart, vraies parties
  complètes à 3 (952 actions) et à 4 joueurs (1 749 actions ; 12 Coups de bouclier, 88 Échanges, 1 Saut), écrans toujours
  d'accord, consoles vides. Pas vérifié : Firefox, Safari, vrai téléphone, lecteur d'écran.
- **Règles maison, étape 1 : traits des héros et blocage** (15/12/2026, demande de Florian, à valider par Bach et
  @OTCHO00) : trot du Cheval (+1 case avec 1, 3 ou 5), armure du Chevalier (capturé seulement par un 6), relance après une
  capture, blocage de deux héros d'un même joueur. Règles en français simple dans `docs/regles.md`. Le serveur envoie
  maintenant les déplacements permis (`turn.moves`) : l'écran ne calcule plus aucun aperçu. À l'écran : barrières sur les
  cases bloquées, textes du trot, de l'armure et de la relance, aide « Les traits des héros ». Vérifié : règles (130
  contrôles, dont 2 400 parties simulées), API (76), écran (`npm test`, essais dans Edge), relecture avec 1,6 million de
  positions tirées au hasard sans écart, vraie partie complète à 3 joueurs (1 324 actions, écrans toujours d'accord). Pas
  vérifié : Firefox, Safari, vrai téléphone, lecteur d'écran.
- **Écran du jeu écrit avec le framework JS** (14/12/2026, demande de Florian, à relire par @OTCHO00) : accueil, salle
  d'attente, panneaux, fenêtre « Quitter », plateau et pions sont des composants ; un état partagé par partie (schéma dans
  `docs/architecture.md`). Rien ne change à l'écran, sauf un petit saut en moins quand 2 pions sont capturés ensemble. Vérifié :
  152 contrôles du jeu (`npm test`), 416 comparaisons avec l'ancienne version dans Edge, vraie partie complète à 2 (273
  lancers) avec relance. Pas vérifié : Firefox, Safari, vrai téléphone, lecteur d'écran.
- **Framework JS complet** (14/12/2026, demande de Florian, à relire par @OTCHO00) : composants avec état et cycle de vie,
  DOM virtuel avec comparaison, état partagé, routeurs avec paramètres et accès réservés, client HTTP, vérification des
  propriétés. Répond à la note du prof et à la partie B3 du sujet, sauf la mini-application (`demo-app/`), à faire.
  Vérifié : 68 contrôles avec Node, 78 dans Edge. Pas vérifié : Firefox, Safari, lecteur d'écran.
- **Quitter et relancer une partie** (14/12/2026, demande de Florian) : bouton « Quitter la partie » en bas à droite, avec
  une fenêtre de confirmation Oui / Non ; à deux, l'autre gagne, à trois ou quatre la partie continue. À la fin, « Relancer
  la partie » ouvre une nouvelle salle d'attente où les autres peuvent entrer. Vérifié : règles (82 contrôles, dont 900
  parties simulées avec des départs), API (72 contrôles), écran (112 contrôles), vraies parties à 2 et 3 dans Edge. Pas
  vérifié : Firefox, Safari, vrai téléphone, lecteur d'écran.
- **Plateau de 56 cases** (13/12/2026, demande de Florian, d'après la photo d'un vrai plateau) : une case de plus dans
  chaque angle intérieur, plus aucun saut en diagonale ; chaque couloir a une vraie case 6, l'arrivée. Couloirs
  plus larges, grand pavé au centre et plateau plus grand à l'écran. Les parties commencées sont converties, chaque personnage reste sur sa case. Vérifié : règles
  (64 contrôles), API (41 contrôles), écran (91 contrôles), conversion des parties existantes, partie complète à 2 dans
  Edge. Pas vérifié : Firefox, Safari, vrai téléphone, lecteur d'écran.
- **Arrivée comme aux petits chevaux** (13/12/2026, demande de Florian après son test) : nombre exact pour entrer dans le
  couloir, recul si on va trop loin, puis case par case avec un 2, 3, 4, 5 et enfin 6. Cases numérotées sur le plateau,
  recul animé et annoncé sur le bouton. Vérifié : règles (60 contrôles, dont toutes les positions avec toutes les faces),
  API (41 contrôles), écran (87 contrôles) et partie complète à 2 dans Edge. Pas vérifié : Firefox, Safari, lecteur
  d'écran.
- **Parties de 2 à 4 joueurs, lancées par l'hôte** (13/12/2026, demande de Florian après son test) : celui qui a créé la
  partie a un bouton « Lancer la partie » dès qu'ils sont 2 ; plus aucun démarrage automatique. À deux, rouge contre vert,
  face à face. Vérifié : règles (50 contrôles, 600 parties simulées à 2, 3 et 4), API (39 contrôles, lancements et
  arrivées simultanés compris), écran (81 contrôles) et vraie partie à 2 dans Edge. Pas vérifié : Firefox, Safari,
  lecteur d'écran.
- **Couleur du joueur et camp qui joue** (13/12/2026, demande de Florian après son test) : l'écran de chaque joueur
  prend la couleur de son camp, et l'écurie du camp qui joue s'illumine sur le plateau. Vérifié dans Edge : vraie partie
  à 4 fenêtres, 16 changements de tour, thèmes clair et sombre, 360 px. Pas vérifié : Firefox, Safari, lecteur d'écran.
- **Framework SASS, version d'origine** (11/12/2026, demande de Florian) : copie du framework du cours dans
  `framework-sass/` (commit `d068bf7`, branche `feat/framework-sass-base`, pas encore fusionnée dans `main`).
- **Framework SASS configurable** (11/12/2026, demande de Florian) : couleurs et polices réglables depuis le jeu,
  plus de Google Fonts, thème forcé avec `data-theme` (commit `ec9e653`, même branche). Vérifié : compilation sans
  erreur avec et sans configuration, aucun mot du jeu dans `framework-sass/src`. Pas encore vu dans un navigateur.
- **Charte graphique « Clair de lune »** (11/12/2026) : `docs/identite.md` (couleurs jour/nuit, 4 camps, polices,
  accessibilité). Fichier écrit, **pas encore commité** (prévu sur la branche `docs/identite-studio`).
- **Framework PHP, version d'origine** (11/12/2026, accord de Bach) : copie de `Documents\php-framework\app` de
  Florian dans `framework-php/`, sans `vendor/` (branche `feat/frameworks-origine`). Vérifié : copie identique
  (`diff -r`), `php -l` sans erreur sur les 11 fichiers, aucun mot du jeu. Pas encore lancé (il faut
  `composer dump-autoload` et Docker).
- **Framework JS, version d'origine** (11/12/2026, accord de @OTCHO00) : `web_api` copié dans `framework-js/src/`.
  Vérifié : identique à la dernière version du dépôt du prof (https://github.com/kmarques/decode-js, 07/12/2026),
  `node --check` sans erreur sur les 8 fichiers JS, aucun mot du jeu. Pas encore ouvert dans un navigateur.

- **Framework SASS corrigé** (11/12/2026, demande de Florian) : ramené dans la branche `feat/frameworks-origine`
  (fichiers pas encore commités) et corrigé : focus visible, reset allégé (gras, italique, listes, champs bordés),
  boutons (tailles, désactivé, survol lisible), liens soulignés, `prefers-reduced-motion`, `.visually-hidden`,
  pages de démonstration en français sans image externe. Vérifié : compilation avec et sans configuration, contrastes
  calculés ≥ 4,5:1 (texte) et ≥ 3:1 (contours) en clair et en sombre, HTML bien formé, aucun mot du jeu
  (vérificateur : OK). Vu dans le navigateur par Florian : en attente de son retour.

- **Plateau du jeu, statique** (11/12/2026, demande de Florian, branche `feat/plateau`) :
  `game/front/` affiche le plateau (52 cases à l'époque, 56 depuis le 13/12/2026, bases, chemins
  d'arrivée, centre, cases sécurisées), les 4 personnages
  de chaque camp avec couleur + motif d'anneau + pictogramme, les chemins néon prêts pour le Tour Nocturne (classe
  `board--night`, pas encore déclenchée par le serveur), la navigation au clavier et les
  annonces pour lecteur d'écran, avec la charte Clair de lune et ses polices locales. Utilise `framework-sass`
  (configuré) et `generateStructure` de `framework-js`. Vérifié : contrôle de géométrie (14 vérifications),
  `node --check`, compilation Sass, contrastes, Edge sans interface (clavier, clic, nuit, mobile, console vide) ;
  vérificateur : OK. Non vérifié : vrai lecteur d'écran, Firefox, vrai téléphone.

- **Dé à l'écran** (12/12/2026, demande de Florian, branche `feat/de`) : panneau à côté du plateau (dessous sur
  mobile), faces avec points, animation coupée si mouvement réduit, bouton protégé contre les doubles clics,
  résultat annoncé une fois, messages selon la réponse du serveur (relance, tour annulé, aucun déplacement, erreurs).
  La source de démonstration du début est remplacée par le serveur depuis le 13/12/2026. Contrat de l'action « lancer le dé » détaillé dans `docs/api.md`. Vérifié :
  `dice.check.js` (8 vérifications, répartition uniforme), Edge sans interface (clic, clavier, mobile, console vide) ;
  vérificateur : OK.

- **Ludo classique à 4 joueurs en ligne** (13/12/2026, demande de Florian, branche `feat/ludo-classique`) : créer ou
  rejoindre une partie par code, ordre des tours, dé tiré par le serveur, 60 s par tour, sortie avec un 6, relance,
  trois 6, capture, cases protégées, couloir, arrivée exacte, classement des 4 joueurs. Écran : joueurs, minuteur,
  personnages jouables mis en évidence, animations, journal. Serveur en PHP et PostgreSQL, lancé par
  `framework-docker/`. Vérifié : règles (39 contrôles, dont 200 parties simulées), API (24 contrôles, dont une partie
  complète et des actions simultanées), écran (72 contrôles) et partie complète jouée dans 4 navigateurs Edge.

## Ce qui reste à faire

- À valider en équipe : 60 s sans coup automatique (au lieu de 45 s avec), 2 joueurs au minimum (au lieu de 3),
  trois 6 gardant les déplacements déjà faits, emplacement de `framework-docker/`.
- ADR demandés par le sujet : base de données (PostgreSQL), synchronisation (interrogation courte), authentification.

- Faire valider en équipe la version du Tour Nocturne proposée par Florian (2 tours, pièges cachés, chacun ne voit
  que ses pions) : voir `docs/decisions.md`, puis corriger `docs/regles.md` (Bach).

- Framework PHP : ajouter les classes de données génériques (entités, repositories), le constructeur de requêtes et la
  CLI demandés par le sujet ; déplacer les exemples (contacts, utilisateurs) vers `demo-app/` (agent backend, avec accord).
- Framework JS : mini-application `demo-app/` de moins de 300 lignes, demandée par le sujet, avec les vues d'exemple
  (agent frontend, avec accord).
- Framework SASS : grille, mixins (responsive, focus visible), composants génériques (champ, conteneur, modale,
  notification, badge, avatar, onglets), tailles de bouton, `prefers-reduced-motion`.
- Trancher en équipe les décisions sur les règles du jeu (document en ligne « Règles du jeu : décisions à trancher »,
  https://claude.ai/artifact/QEkwXiL9219udfmMnQipeG, partagé par Florian).
- Versionner le cahier des charges de l'équipe dans `docs/` (il est cité par `docs/api.md` et `docs/architecture.md`).
- Ajouter au contrat d'API les routes manquantes (signalement, export RGPD, historique) avec Bach.

## Problèmes connus

- Plateau rétréci (environ 290 px) vu sur 2 photos « page entière » prises par les essais automatiques (20/12/2026),
  jamais reproduit ensuite (35 310 mesures dans Edge, 208 photos). Probablement une photo prise pendant une remise en page.
  Si un humain le voit dans Edge : noter s'il dure et relancer `mesure-vraie.mjs` (scratchpad).
- **Attaques reçues onglet fermé** : un joueur qui ouvre un nouvel onglet ne voit pas le résumé des attaques reçues
  avant (la malédiction reste visible dans la liste des joueurs). **Raison « pas maintenant »** après une relance due à
  une capture : l'état ne dit pas si le joueur a déjà lancé ; un champ `turn.hasRolled` (déjà connu du serveur) le
  permettrait (à proposer à Bach).
- 15/12/2026 — Une partie arrêtée sur « choisissez un personnage » au moment de la mise à jour des règles peut n'avoir aucun
  choix permis (blocage) : le joueur attend la fin de ses 60 s. Un onglet ouvert avant la mise à jour doit être rechargé.
- 15/12/2026 — Les actions refusées par le serveur sont écrites dans le journal du serveur (`error_log`), pas en base. À vérifier avec le cahier des charges : s'il demande un enregistrement en base, il reste à le faire.
- 13/12/2026 — Durée des parties : la nouvelle arrivée les allonge d'environ 60 % (simulation à 5 s par tour, plateau de
  56 cases : 18 min à 2 joueurs, 30 min à 3, 44 min à 4), au-dessus de la cible de 20 à 30 minutes à 4. À mesurer avec de vrais joueurs, puis à trancher.
- Le rebond des pions jouables (`game/front/styles/components/_pawn.scss`) tourne sans fin pendant le choix : à limiter à
  5 secondes (WCAG 2.2.2). Coupé si l'utilisateur a demandé de réduire les animations.
- 13/12/2026 — Si l'hôte ferme son onglet dans la salle d'attente sans appuyer sur « Quitter la partie », personne d'autre
  ne peut lancer la partie : il faut en créer une autre.
- 14/12/2026 — Si la réponse à « Relancer la partie » se perd (coupure réseau au mauvais moment), ce joueur est déjà dans
  la nouvelle partie sans pouvoir y entrer. S'il était le premier à relancer, il en est l'hôte et personne ne peut la
  lancer : il faut en créer une autre depuis l'accueil.
- 14/12/2026 — Sur un écran large mais très bas (moins de 530 px de haut), « Quitter la partie » peut demander de faire
  défiler la page à la fin d'une partie à 4.
- 13/12/2026 — Un joueur qui ferme son onglet perd sa place : ses tours attendent 60 s à chaque fois.
- 13/12/2026 — Les parties abandonnées restent en base ; rien ne limite le nombre de parties créées.
- 13/12/2026 — À 360 px de large, 3 personnages ou plus sur une case sont difficiles à distinguer (les boutons du
  panneau « Dé » restent lisibles).
- 13/12/2026 — Écran testé seulement dans Edge : reste à essayer Firefox, un vrai téléphone et un lecteur d'écran.
- 11/12/2026 — Plateau : sur un écran de 360 px, une case mesure environ 22 px (WCAG 2.2 conseille 24 px).
- 11/12/2026 — Polices TTF variables : environ 1,8 Mo à charger (pas d'outil autorisé pour les convertir en woff2).
- 11/12/2026 — Contradiction entre le `CLAUDE.md` de l'équipe et le cahier des charges : Tour Nocturne état ou
  indicateur, noms des tables (`actions` / `coups`, `games.version` / `parties.version_etat`). À trancher en équipe.
- 11/12/2026 — Framework SASS : une liste avec n'importe quelle classe perd ses puces (choix voulu) ; boutons de
  formulaire sans classe sans style (future tâche formulaires).
- 11/12/2026 — `_to_delete/` (copie du dépôt, `.git` compris) n'est exclu que sur le poste de Florian
  (`.git/info/exclude`). Piste : le ranger hors du dépôt. (Les PDF sont maintenant ignorés par `.gitignore`.)
- 11/12/2026 — Framework PHP : l'espace de noms `App\` mélange les outils (`App\Lib\…`) et les exemples (le reste des
  défauts d'origine est corrigé depuis le 29/12/2026).
