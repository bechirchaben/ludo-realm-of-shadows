// Réglages du plateau et de l'interface : aucune autre valeur chiffrée ne doit
// être écrite en dur dans les modules du jeu.

// --- Géométrie du plateau classique (grille carrée) ---

// Nombre de lignes et de colonnes de la grille.
export const GRID_SIZE = 15;

// Côté d'une base (écurie), posée dans chaque coin de la grille.
export const BASE_SIZE = 6;

// Largeur d'un bras de la croix (et côté de la Zone de Victoire au centre).
export const ARM_WIDTH = 3;

// Nombre de cases du circuit principal.
export const CIRCUIT_LENGTH = 52;

// Nombre de cases dans un chemin de finition.
export const HOME_PATH_LENGTH = 5;

// Écart entre la case de départ d'un camp et la dernière case du circuit qu'il
// parcourt avant son chemin de finition (il ne fait pas un tour complet).
export const HOME_ENTRY_OFFSET = CIRCUIT_LENGTH - 2;

// --- Camps ---

// PROVISOIRE (à valider en équipe) : camps dans l'ordre horaire en partant de
// la base en haut à gauche. Le camp k part de la case 13 × k du circuit
// (index 0 = case de sortie du camp rouge).
// `name` sert dans les phrases (« camp bleu »), `label` dans l'affichage.
// Le motif de l'anneau de chaque camp est dans le Sass (components/_pawn).
export const CAMPS = Object.freeze([
  Object.freeze({ id: "red", name: "rouge", label: "Rouge" }),
  Object.freeze({ id: "blue", name: "bleu", label: "Bleu" }),
  Object.freeze({ id: "green", name: "vert", label: "Vert" }),
  Object.freeze({ id: "pink", name: "rose", label: "Rose" }),
]);

// Nombre de cases du circuit entre deux cases de départ (52 / 4 = 13).
export const CELLS_PER_CAMP = CIRCUIT_LENGTH / CAMPS.length;

// PROVISOIRE (décision d'équipe en attente) : cases sécurisées, données par
// leur décalage depuis la case de départ de chaque camp. 0 = la case de départ,
// 8 = la règle classique du Ludo. Changer cette seule liste suffit à les déplacer.
export const SAFE_OFFSETS = Object.freeze([0, 8]);

// --- Personnages ---

// Les 4 personnages de chaque camp, dans l'ordre de leurs emplacements de base
// (haut-gauche, haut-droite, bas-gauche, bas-droite).
export const CHARACTERS = Object.freeze([
  Object.freeze({ id: "horse", name: "Cheval" }),
  Object.freeze({ id: "knight", name: "Chevalier" }),
  Object.freeze({ id: "mage", name: "Mage" }),
  Object.freeze({ id: "thief", name: "Voleur" }),
]);

// Emplacements des personnages dans une base, relatifs au coin haut-gauche de
// la base ; chaque emplacement occupe un carré de SLOT_SIZE cases.
export const SLOT_SIZE = 2;
export const BASE_SLOTS = Object.freeze([
  Object.freeze({ row: 1, col: 1 }),
  Object.freeze({ row: 1, col: 3 }),
  Object.freeze({ row: 3, col: 1 }),
  Object.freeze({ row: 3, col: 3 }),
]);

// --- Dé (contrat docs/api.md, action « lancer le dé ») ---

// Nombre de faces du dé : une face vaut de 1 à DICE_FACES.
export const DICE_FACES = 6;

// Nombre maximal de 6 consécutifs dans un tour (le 3e annule le tour).
export const MAX_SIXES_IN_A_ROW = 3;

// Étapes d'un tour : liste fermée des valeurs de `step` dans les réponses.
export const TURN_STEPS = Object.freeze(["draw", "action", "roll", "move", "resolve"]);

// Démonstration seulement : attente réseau simulée avant la réponse, et
// identifiant de joueur renvoyé comme `activePlayerId`.
export const DICE_DEMO_DELAY_MS = 300;
export const DICE_DEMO_PLAYER_ID = 1;

// Animation du lancer : durée totale (au plus 600 ms) et intervalle entre
// deux changements de face affichés. Supprimée si l'utilisateur a demandé de
// réduire les animations.
export const DICE_ROLL_ANIMATION_MS = 500;
export const DICE_ROLL_FRAME_MS = 100;

// --- Interface ---

// Requête média « réduire les animations » de l'appareil.
export const REDUCED_MOTION_QUERY = "(prefers-reduced-motion: reduce)";

// Délai entre l'effacement et l'écriture d'une annonce ARIA : sans lui, un
// lecteur d'écran ne relit pas deux fois de suite le même message.
export const ANNOUNCE_DELAY_MS = 50;
