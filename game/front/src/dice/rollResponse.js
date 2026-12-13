// Lecture d'un lancer de dé envoyé par le serveur (docs/api.md : événement
// `rolled` et champ `lastRoll`) et ses textes. Module pur, sans DOM.
// Le navigateur n'est jamais l'arbitre : la face et ses conséquences (relance,
// tour arrêté…) sont décidées par le serveur, ici on les vérifie et on les lit.

import { DICE_FACES, MAX_SIXES_IN_A_ROW } from "../config/constants.js";
import { isBoolean, isId, isInteger, isObject } from "../utils/checks.js";

const isFace = (value) => isInteger(value, 1, DICE_FACES);

/**
 * Champs propres à un événement `rolled`.
 * @returns {{face: number, extraRoll: boolean, sixesInARow: number,
 *   turnCancelled: boolean, noMovePossible: boolean}|null} null si mal formé
 */
export function readRoll(event) {
  const valid = isObject(event)
    && isFace(event.face)
    && isBoolean(event.extraRoll)
    && isInteger(event.sixesInARow, 0, MAX_SIXES_IN_A_ROW)
    && isBoolean(event.turnCancelled)
    && isBoolean(event.noMovePossible);
  if (!valid) return null;
  const { face, extraRoll, sixesInARow, turnCancelled, noMovePossible } = event;
  return { face, extraRoll, sixesInARow, turnCancelled, noMovePossible };
}

/**
 * Dernier lancer de la partie, ou null s'il n'y en a pas encore eu.
 * @throws {Error} si la forme est incorrecte
 */
export function readLastRoll(lastRoll) {
  if (lastRoll === null) return null;
  if (!isObject(lastRoll) || !isId(lastRoll.playerId) || !isFace(lastRoll.face)) {
    throw new Error("Réponse hors contrat (docs/api.md) : dernier lancer.");
  }
  return { playerId: lastRoll.playerId, face: lastRoll.face };
}

/**
 * Phrase d'un lancer, dite à celui qui joue (« Vous… ») ou aux autres. Le tour
 * arrêté est cité seul ; sinon « aucun déplacement », puis la relance, mais
 * seulement si elle est immédiate (après un déplacement, le tour l'annonce).
 * @param {NonNullable<ReturnType<typeof readRoll>>} roll
 * @param {{name: string, isYou: boolean}} player
 */
export function describeRoll(roll, { name, isYou }) {
  const sentences = [isYou ? `Vous avez fait ${roll.face}.` : `${name} a fait ${roll.face}.`];
  if (roll.turnCancelled) {
    sentences.push("Troisième 6 de suite : le tour s'arrête.");
  } else if (roll.noMovePossible) {
    sentences.push("Aucun déplacement possible.");
    if (roll.extraRoll) sentences.push(isYou ? "Vous relancez." : `${name} relance.`);
  }
  return sentences.join(" ");
}

/** Nom accessible du dé (« Dé : 4 », ou pas encore lancé). */
export function diceLabel(face) {
  return face ? `Dé : ${face}` : "Dé : pas encore lancé";
}

/** Texte sous le dé : qui a lancé en dernier, et combien. */
export function lastRollText(lastRoll, player) {
  if (!lastRoll || !player) return "Pas encore de lancer";
  return `Dernier lancer : ${player.isYou ? "vous" : player.name}, ${lastRoll.face}`;
}
