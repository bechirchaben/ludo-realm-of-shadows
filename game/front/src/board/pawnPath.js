// Place d'un personnage sur le plateau selon sa progression (docs/api.md) :
// module pur. Le serveur donne la progression ; ici on la traduit seulement en
// emplacement à afficher. Aucune règle du jeu n'est décidée dans ce fichier.

import {
  CAMPS,
  CELLS_PER_CAMP,
  CIRCUIT_LENGTH,
  FINISH_PROGRESS,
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

/**
 * Étapes d'un déplacement, case par case (sans la position de départ).
 * Une sortie de l'écurie, ou un déplacement inattendu, se fait en une étape.
 * @param {number|null} from
 * @param {number} to
 * @returns {number[]}
 */
export function progressSteps(from, to) {
  if (from === null || to <= from) return [to];
  return Array.from({ length: to - from }, (_, step) => from + step + 1);
}

/**
 * Progression d'arrivée à montrer en aperçu. Simple affichage pour un
 * personnage que le serveur a déjà déclaré jouable ; c'est lui qui décide.
 */
export function previewProgress(progress, face) {
  return progress === null ? 0 : Math.min(progress + face, FINISH_PROGRESS);
}

/** Où se trouve le personnage : écurie, parcours (circuit ou finition), arrivée. */
export function zoneOf(progress) {
  if (progress === null) return "stable";
  return progress >= FINISH_PROGRESS ? "finished" : "path";
}
