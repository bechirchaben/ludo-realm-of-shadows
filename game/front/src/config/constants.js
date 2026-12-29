// Réglages du plateau et de l'interface : aucune autre valeur chiffrée ne doit
// être écrite en dur dans les modules du jeu.

// --- Géométrie du plateau classique (grille carrée) ---

// Nombre de lignes et de colonnes de la grille.
export const GRID_SIZE = 15;

// Côté d'une base (écurie), posée dans chaque coin de la grille.
export const BASE_SIZE = 6;

// Largeur d'un bras de la croix : deux rangées du circuit et, entre elles, un couloir.
export const ARM_WIDTH = 3;

// Nombre de cases du circuit principal, comme aux petits chevaux.
export const CIRCUIT_LENGTH = 56;

// Nombre de cases dans un chemin de finition (« couloir » dans les textes
// affichés). La dernière est l'arrivée, la Zone de Victoire du camp.
export const HOME_PATH_LENGTH = 6;

// Écart entre la case de départ d'un camp et la dernière case du circuit qu'il
// parcourt avant son chemin de finition (il ne fait pas un tour complet).
export const HOME_ENTRY_OFFSET = CIRCUIT_LENGTH - 2;

// Progression d'un personnage (docs/api.md) : null = à l'écurie, 0 à 54 = sur le
// circuit, compté depuis la case de départ de son camp, 55 à 59 = cases 1 à 5 du
// chemin de finition, 60 = arrivé, sur la case 6.
export const HOME_PATH_START = HOME_ENTRY_OFFSET + 1;
// Case du circuit juste devant le couloir : on s'y arrête avant de reculer.
export const HOME_FRONT = HOME_PATH_START - 1;
export const FINISH_PROGRESS = HOME_FRONT + HOME_PATH_LENGTH;

// --- Camps ---

// Camps dans l'ordre des places du contrat (docs/api.md : 1 rouge, 2 bleu,
// 3 vert, 4 rose), dans le sens horaire depuis l'écurie en haut à gauche. Le
// camp k part de la case 14 × k du circuit (index 0 = départ du camp rouge).
// `name` sert dans les phrases (« camp bleu »), `label` dans l'affichage.
// Le motif de l'anneau de chaque camp est dans le Sass (abstracts/_camps).
export const CAMPS = Object.freeze([
  Object.freeze({ id: "red", name: "rouge", label: "Rouge" }),
  Object.freeze({ id: "blue", name: "bleu", label: "Bleu" }),
  Object.freeze({ id: "green", name: "vert", label: "Vert" }),
  Object.freeze({ id: "pink", name: "rose", label: "Rose" }),
]);

// Les mêmes camps, retrouvés par leur identifiant : CAMPS_BY_ID.get("blue").name.
// À lire seulement, ne pas modifier (une Map ne peut pas être figée).
export const CAMPS_BY_ID = new Map(CAMPS.map((camp) => [camp.id, camp]));

// Nombre de cases du circuit entre deux cases de départ (56 / 4 = 14).
export const CELLS_PER_CAMP = CIRCUIT_LENGTH / CAMPS.length;

// Cases sécurisées du contrat (docs/api.md, règle 6), données par leur décalage
// depuis la case de départ de chaque camp : 0 = le départ, 9 = l'étoile. Simple
// affichage : c'est le serveur qui interdit la capture sur ces cases.
export const SAFE_OFFSETS = Object.freeze([0, 9]);

// --- Personnages ---

// Les 4 personnages de chaque camp, dans l'ordre de leurs emplacements de base
// (haut-gauche, haut-droite, bas-gauche, bas-droite).
export const CHARACTERS = Object.freeze([
  Object.freeze({ id: "horse", name: "Cheval" }),
  Object.freeze({ id: "knight", name: "Chevalier" }),
  Object.freeze({ id: "mage", name: "Mage" }),
  Object.freeze({ id: "thief", name: "Voleur" }),
]);

// Les mêmes personnages, retrouvés par leur identifiant : CHARACTERS_BY_ID.get("mage").name.
// À lire seulement, ne pas modifier (une Map ne peut pas être figée).
export const CHARACTERS_BY_ID = new Map(CHARACTERS.map((character) => [character.id, character]));

// Emplacements des personnages dans une base, relatifs au coin haut-gauche de
// la base ; chaque emplacement occupe un carré de SLOT_SIZE cases.
export const SLOT_SIZE = 2;
export const BASE_SLOTS = Object.freeze([
  Object.freeze({ row: 1, col: 1 }),
  Object.freeze({ row: 1, col: 3 }),
  Object.freeze({ row: 3, col: 1 }),
  Object.freeze({ row: 3, col: 3 }),
]);

// --- Dé (docs/api.md) ---

// Nombre de faces du dé : une face vaut de 1 à DICE_FACES.
export const DICE_FACES = 6;
// Face du dé avant le premier lancer : aucun point.
export const NO_FACE = 0;

// Nombre maximal de 6 consécutifs dans un tour (le 3e arrête le tour).
export const MAX_SIXES_IN_A_ROW = 3;

// Étapes d'un tour : liste fermée des valeurs de `step` (docs/api.md). Les cartes,
// les pouvoirs et la nuit n'en ajoutent pas : la pioche est automatique.
export const TURN_STEPS = Object.freeze(["roll", "move"]);

// Pouvoirs des héros que l'écran sait montrer (docs/api.md, règles 11 à 14 et 23) :
// `id` est la valeur de `power` dans le contrat. Le Saut d'obstacle du Cheval n'en
// fait pas partie : c'est un déplacement (`jump` dans `turn.moves`). Un pouvoir
// inconnu, ajouté plus tard par le serveur, est ignoré.
// `character` : le héros qui a ce pouvoir (CHARACTERS).
export const POWERS = Object.freeze([
  Object.freeze({ id: "shieldBash", name: "Coup de bouclier", character: "knight" }),
  Object.freeze({ id: "swap", name: "Échange téléporté", character: "mage" }),
  Object.freeze({ id: "steal", name: "Vol à la tire", character: "thief" }),
]);

// Pouvoir du Cheval, montré pour information dans les pouvoirs des héros : il se
// choisit en déplaçant le Cheval (`jump` dans `turn.moves`).
export const JUMP_POWER = Object.freeze({ id: "jump", name: "Saut d'obstacle", character: "horse" });

// Recharge (docs/api.md, règle 38) : après usage, nombre de ses tours avant de pouvoir
// réutiliser le pouvoir. C'est le serveur qui compte (`cooldown`) : ces nombres servent
// à l'aide et à vérifier les réponses. Le Cheval n'a pas de recharge.
export const POWER_COOLDOWNS = Object.freeze({ shieldBash: 2, swap: 3, steal: 3 });
export const COOLDOWN_MAX = Math.max(...Object.values(POWER_COOLDOWNS));

// Distances des règles, en cases, écrites dans les aides et sur les cartes. C'est le
// serveur qui les applique (game/api/src/Rules/GameRules.php) : mêmes valeurs.
// Protection arcanique : alliés du Mage à cette distance ou moins.
export const ARCANE_SHIELD_RANGE = 3;
// Coup de bouclier (de jour comme à l'aveugle) : recul de l'adversaire touché.
export const SHIELD_BASH_PUSH = 3;
// Échange téléporté et Vol à la tire : portée.
export const SWAP_RANGE = 10;
export const STEAL_RANGE = 4;
// Poussée de force et Case à pics : recul du héros touché.
export const FORCE_PUSH_DISTANCE = 2;
export const SPIKE_TRAP_DISTANCE = 5;

// --- Tour Nocturne (docs/api.md, règles 30 à 37) ---

// Phases du jeu (`clock.phase`) et nombre de tours complets de chacune : 5 de jour,
// puis 2 de nuit, en boucle. C'est le serveur qui compte : ces nombres servent aux
// vérifications et aux aides.
export const PHASES = Object.freeze(["day", "night"]);
export const DAY_ROUNDS = 5;
export const NIGHT_ROUNDS = 2;
// Cases de plus du Voleur la nuit (`shadow`, règle 36), pour les textes.
export const SHADOW_BONUS = 2;
// Côtés du Coup de bouclier à l'aveugle (`side`, règle 35).
export const BLIND_SIDES = Object.freeze(["ahead", "behind"]);
// Bandeau « La nuit tombe » / « Le jour se lève » : il se ferme seul après ce délai.
export const PHASE_BANNER_MS = 5000;

// --- Cartes Jour (docs/api.md, règles 16 à 23) ---

// Nombre maximal de cartes dans une main. La liste des cartes est dans cards/cardList.js.
export const HAND_MAX = 4;

// Paquet Jour à l'écran : nombre de dos de cartes dessinés au plus pour la pile.
export const DECK_LAYERS_MAX = 3;

// Pioche : la carte sort du paquet, rejoint la main et se retourne. Durée totale, et
// décalage entre deux cartes piochées ensemble. Sous « réduire les animations », la
// carte apparaît directement.
export const CARD_DRAW_MS = 800;
export const CARD_DRAW_STAGGER_MS = 150;

// Fenêtre « Vous avez été touché ! » : nom de la mémoire de l'onglet (sessionStorage,
// suivi du numéro de la partie) et nombre d'attaques déjà montrées qu'elle retient.
export const ATTACKS_KEY = "ludo.attacks";
export const ATTACKS_MEMORY_MAX = 50;

// Animation du lancer : durée totale (au plus 600 ms) et intervalle entre
// deux changements de face affichés. Supprimée si l'utilisateur a demandé de
// réduire les animations.
export const DICE_ROLL_ANIMATION_MS = 500;
export const DICE_ROLL_FRAME_MS = 100;

// --- Partie en ligne (docs/api.md) ---

// Adresse de l'API, depuis la racine du site.
export const API_ROOT = "/api";

// Nombre de joueurs d'une partie : l'hôte peut la lancer à partir de MIN_PLAYERS.
export const MIN_PLAYERS = 2;
export const MAX_PLAYERS = 4;

export const GAME_STATUSES = Object.freeze(["waiting", "playing", "finished"]);

// Pseudo : longueur une fois les espaces du début et de la fin retirés.
export const NAME_MIN_LENGTH = 2;
export const NAME_MAX_LENGTH = 20;

// Code d'une partie : sans I, O, 0 ni 1, faciles à confondre.
export const CODE_LENGTH = 6;
export const CODE_CHARACTERS = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";

// Paramètre d'adresse d'un lien d'invitation (?code=K7M2QX).
export const CODE_PARAMETER = "code";

// Nom de la session gardée par l'onglet (sessionStorage).
export const SESSION_KEY = "ludo.session";

// Interrogation du serveur : délai entre deux demandes, attente maximale d'une
// réponse, et délai le plus long entre deux essais quand le réseau est coupé.
export const POLL_INTERVAL_MS = 1000;
export const REQUEST_TIMEOUT_MS = 10000;
export const RETRY_MAX_INTERVAL_MS = 5000;

// Partie finie : on interroge encore le serveur, moins souvent, pour voir qui part
// et si quelqu'un relance une partie.
export const FINISHED_POLL_INTERVAL_MS = 2000;

// --- Minuteur du tour ---

// Intervalle de mise à jour de l'affichage, et seuil « bientôt fini ».
export const TIMER_REFRESH_MS = 250;
export const TIMER_LOW_MS = 10000;

// --- Animations de la partie ---

// Durée d'un pas (une case) et du retour à l'écurie d'un personnage capturé.
export const PAWN_STEP_MS = 160;
export const PAWN_CAPTURE_MS = 450;
// Durée du déplacement d'un personnage repoussé ou échangé par un pouvoir : il
// glisse d'un seul geste, sans passer case par case.
export const PAWN_POWER_MS = 450;
// Héros pris dans un piège : il s'enfonce dans une Fosse piégée et remonte, sonné,
// ou tremble sur une Case à pics (avant de reculer, en PAWN_POWER_MS). Animations
// réduites ou coupées : la case du piège clignote brièvement, sans mouvement.
export const TRAP_FALL_MS = 800;
export const TRAP_SHAKE_MS = 600;
export const TRAP_FLASH_MS = 700;

// Au-delà de cette durée d'animations en attente, on affiche directement
// l'état du serveur : le retard ne s'accumule jamais.
export const ANIMATION_BACKLOG_MAX_MS = 4000;

// Nombre de lignes gardées dans le journal.
export const JOURNAL_LENGTH = 6;

// --- Interface ---

// Requête média « réduire les animations » de l'appareil.
export const REDUCED_MOTION_QUERY = "(prefers-reduced-motion: reduce)";

// Délai entre l'effacement et l'écriture d'une annonce ARIA : sans lui, un
// lecteur d'écran ne relit pas deux fois de suite le même message.
export const ANNOUNCE_DELAY_MS = 50;

// Après une longue absence, seuls les derniers événements sont annoncés.
export const ANNOUNCED_EVENTS_MAX = 4;
