// Place d'un personnage sur le plateau selon sa progression (docs/api.md) :
// module pur. Le serveur donne la progression ; ici on la traduit seulement en
// emplacement à afficher. Aucune règle du jeu n'est décidée dans ce fichier.

import {
  CAMPS,
  CELLS_PER_CAMP,
  CIRCUIT_LENGTH,
  FINISH_PROGRESS,
  HOME_FRONT,
  HOME_PATH_START,
} from "../config/constants.js";

// Noms des emplacements : un texte court, utilisé comme clé entre le modèle du
// plateau, les éléments de la page (data-place) et les personnages.
export const circuitPlace = (index) => `circuit-${index}`;
export const homePlace = (campId, step) => `home-${campId}-${step}`;
export const basePlace = (campId, pawn) => `base-${campId}-${pawn}`;

/**
 * Numéro affiché d'une case du circuit (« Case 18 ») : la case commune du contrat
 * (`square`, 0 à 55, la même pour tous les joueurs) compte à partir de 0, l'écran à partir de 1.
 */
export const squareNumber = (square) => square + 1;

/**
 * Emplacement d'un personnage.
 * @param {string} campId
 * @param {number} pawn numéro du personnage (0 à 3)
 * @param {number|null} progress
 * @returns {string}
 */
export function placeOf(campId, pawn, progress) {
  if (progress === null) return basePlace(campId, pawn);
  if (progress >= HOME_PATH_START) return homePlace(campId, progress - HOME_PATH_START);
  const campIndex = CAMPS.findIndex((camp) => camp.id === campId);
  return circuitPlace((campIndex * CELLS_PER_CAMP + progress) % CIRCUIT_LENGTH);
}

/**
 * Case juste derrière un personnage du circuit, sur le circuit commun : sur sa case de
 * départ (0), c'est la case d'avant, la dernière du camp précédent.
 */
export function placeBehind(campId, pawn, progress) {
  if (progress > 0) return placeOf(campId, pawn, progress - 1);
  const campIndex = CAMPS.findIndex((camp) => camp.id === campId);
  return circuitPlace((campIndex * CELLS_PER_CAMP + CIRCUIT_LENGTH - 1) % CIRCUIT_LENGTH);
}

/** Numéro d'une case du couloir : 1 à 6, la dernière étant l'arrivée. */
export const homeNumber = (progress) => progress - HOME_FRONT;

/**
 * Étapes d'un déplacement, case par case (sans la position de départ).
 * Une sortie de l'écurie, ou un déplacement inattendu, se fait en une étape.
 * @param {number|null} from
 * @param {number} to
 * @param {boolean} bounced dit par le serveur : va jusque devant le couloir
 *   (s'il n'y est pas déjà), puis recule. Comparer `from` et `to` ne suffit pas pour le savoir.
 * @returns {number[]}
 */
export function progressSteps(from, to, bounced) {
  const forward = (start, end) => Array.from({ length: end - start }, (_, step) => start + step + 1);
  const backward = (start, end) => Array.from({ length: start - end }, (_, step) => start - step - 1);
  if (from === null) return [to];
  if (bounced) return [...forward(from, HOME_FRONT), ...backward(HOME_FRONT, to)];
  return to > from ? forward(from, to) : [to];
}

/** Où se trouve le personnage : écurie, parcours (circuit ou finition), arrivée. */
export function zoneOf(progress) {
  if (progress === null) return "stable";
  return progress >= FINISH_PROGRESS ? "finished" : "path";
}
