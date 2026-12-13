// Place d'un personnage sur le plateau selon sa progression (docs/api.md) :
// module pur. Le serveur donne la progression ; ici on la traduit seulement en
// emplacement à afficher. Aucune règle du jeu n'est décidée dans ce fichier :
// l'aperçu suit la même règle que le serveur, qui a le dernier mot.

import {
  CAMPS,
  CELLS_PER_CAMP,
  CIRCUIT_LENGTH,
  DICE_FACES,
  FINISH_PROGRESS,
  HOME_FRONT,
  HOME_PATH_START,
} from "../config/constants.js";

// Noms des emplacements : un texte court, utilisé comme clé entre le modèle du
// plateau, les éléments de la page (data-place) et les personnages.
export const circuitPlace = (index) => `circuit-${index}`;
export const homePlace = (campId, step) => `home-${campId}-${step}`;
export const basePlace = (campId, pawn) => `base-${campId}-${pawn}`;
export const FINISH_PLACE = "finish";

/**
 * Emplacement d'un personnage.
 * @param {string} campId
 * @param {number} pawn numéro du personnage (0 à 3)
 * @param {number|null} progress
 * @returns {string}
 */
export function placeOf(campId, pawn, progress) {
  if (progress === null) return basePlace(campId, pawn);
  if (progress >= FINISH_PROGRESS) return FINISH_PLACE;
  if (progress >= HOME_PATH_START) return homePlace(campId, progress - HOME_PATH_START);
  const campIndex = CAMPS.findIndex((camp) => camp.id === campId);
  return circuitPlace((campIndex * CELLS_PER_CAMP + progress) % CIRCUIT_LENGTH);
}

/** Numéro d'une position du couloir : 1 à 5, puis 6 pour le centre. */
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

/**
 * Déplacement à montrer en aperçu, selon la règle 3 de docs/api.md. Simple
 * affichage pour un personnage déjà déclaré jouable : c'est le serveur qui décide.
 * @param {number|null} progress
 * @param {number} face
 * @returns {{to: number, bounced: boolean}|null} null : ne peut pas bouger
 */
export function previewMove(progress, face) {
  if (progress === null) return face === DICE_FACES ? { to: 0, bounced: false } : null;
  // Dans le couloir : une case à la fois, avec le numéro de la suivante.
  if (progress >= HOME_PATH_START) {
    const next = progress + 1;
    return next <= FINISH_PROGRESS && face === homeNumber(next) ? { to: next, bounced: false } : null;
  }
  const target = progress + face;
  if (target <= HOME_PATH_START) return { to: target, bounced: false };
  // Trop loin : les points en trop se jouent en reculant (tous, s'il est déjà devant).
  const extra = target - HOME_FRONT;
  return { to: HOME_FRONT - extra, bounced: true };
}

/** Où se trouve le personnage : écurie, parcours (circuit ou finition), arrivée. */
export function zoneOf(progress) {
  if (progress === null) return "stable";
  return progress >= FINISH_PROGRESS ? "finished" : "path";
}
