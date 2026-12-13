// Lecture de la réponse « lancer le dé » (docs/api.md) : module pur, sans DOM.
// Le navigateur n'est jamais l'arbitre : il vérifie seulement que la réponse
// a la forme attendue avant de l'afficher, et la met en phrases. Les
// conséquences du lancer (relance, tour annulé…) sont décidées par le serveur.

import { DICE_FACES, MAX_SIXES_IN_A_ROW, TURN_STEPS } from "../config/constants.js";

const isInteger = (value, min, max) => Number.isInteger(value) && value >= min && value <= max;
const isObject = (value) => typeof value === "object" && value !== null;
const isBoolean = (value) => typeof value === "boolean";

/**
 * Vérifie la forme d'une réponse 200 et renvoie ses champs (et eux seuls).
 * Un champ ajouté plus tard par le serveur est ignoré, pas refusé.
 * @param {unknown} response
 * @returns {{roll: {face: number, extraRoll: boolean, sixesInARow: number,
 *   turnCancelled: boolean, noMovePossible: boolean},
 *   version: number, step: string, activePlayerId: number}}
 * @throws {Error} si la réponse ne respecte pas le contrat
 */
export function readRollResponse(response) {
  const roll = isObject(response) ? response.roll : undefined;
  const valid = isObject(roll)
    && isInteger(roll.face, 1, DICE_FACES)
    && isBoolean(roll.extraRoll)
    && isInteger(roll.sixesInARow, 0, MAX_SIXES_IN_A_ROW)
    && isBoolean(roll.turnCancelled)
    && isBoolean(roll.noMovePossible)
    && isInteger(response.version, 0, Number.MAX_SAFE_INTEGER)
    && TURN_STEPS.includes(response.step)
    // Identifiant de joueur : entier positif.
    && isInteger(response.activePlayerId, 1, Number.MAX_SAFE_INTEGER);
  if (!valid) {
    throw new Error("Réponse du lancer de dé invalide (contrat docs/api.md).");
  }
  const { face, extraRoll, sixesInARow, turnCancelled, noMovePossible } = roll;
  return {
    roll: { face, extraRoll, sixesInARow, turnCancelled, noMovePossible },
    version: response.version,
    step: response.step,
    activePlayerId: response.activePlayerId,
  };
}

/**
 * Phrases à afficher et à annoncer pour un lancer. Le tour annulé est cité
 * seul (le serveur renvoie alors noMovePossible et extraRoll à false) ; sinon
 * « Aucun déplacement possible » puis « Vous relancez », l'un, l'autre ou
 * les deux.
 * @param {{face: number, extraRoll: boolean, turnCancelled: boolean, noMovePossible: boolean}} roll
 * @returns {{result: string, announcement: string}}
 */
export function describeRoll(roll) {
  const consequences = [];
  if (roll.turnCancelled) {
    consequences.push("Trois 6 de suite : tour annulé");
  } else {
    if (roll.noMovePossible) consequences.push("Aucun déplacement possible");
    if (roll.extraRoll) consequences.push("Vous relancez");
  }
  const consequence = consequences.map((text) => `. ${text}`).join("");
  return {
    result: `Résultat : ${roll.face}${consequence}`,
    announcement: `Dé : ${roll.face}${consequence}`,
  };
}

/** Nom accessible du dé (« Dé : 4 », ou pas encore lancé). */
export function diceLabel(face) {
  return face ? `Dé : ${face}` : "Dé : pas encore lancé";
}

// Message affiché tant qu'aucun lancer n'a eu lieu.
export const NO_RESULT_TEXT = "Résultat : aucun";

// Message d'un lancer refusé ou en échec, selon le code d'erreur du contrat
// (champ `code` de l'erreur reçue). Tout autre cas : message générique.
export const ROLL_ERROR_TEXT = "Le lancer a échoué, réessayez.";
export const ROLL_ERROR_MESSAGES = Object.freeze({
  NOT_YOUR_TURN: "Ce n'est pas votre tour.",
  WRONG_STEP: "Ce n'est pas le moment de lancer le dé.",
  GAME_NOT_PLAYING: "La partie n'est pas en cours.",
  STALE_VERSION: "La partie a changé, rechargement nécessaire.",
});

/**
 * Message à afficher pour une erreur de lancer.
 * @param {unknown} error erreur reçue (avec éventuellement un `code` du contrat)
 */
export function rollErrorMessage(error) {
  const code = isObject(error) ? error.code : undefined;
  if (typeof code === "string" && Object.hasOwn(ROLL_ERROR_MESSAGES, code)) {
    return ROLL_ERROR_MESSAGES[code];
  }
  return ROLL_ERROR_TEXT;
}
