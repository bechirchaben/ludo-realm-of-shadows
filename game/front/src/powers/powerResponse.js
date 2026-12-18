// Lecture des pouvoirs envoyés par le serveur (docs/api.md : `turn.powers` et
// l'événement `powerUsed`). Module pur, vérifié par powerResponse.check.js.
// L'écran montre ces pouvoirs et leurs résultats tels quels : il ne les recalcule
// jamais. Un pouvoir que l'écran ne connaît pas (constants.js, POWERS) est laissé
// de côté, sans refuser la réponse : le serveur en ajoutera avec les cartes.

import { HOME_FRONT, POWERS } from "../config/constants.js";
import {
  areDistinct, arePawnRefs, expect, isPawn, isPawnRef, readPawnRef, readPawnRefs,
} from "../api/readHelpers.js";
import { isInteger, isObject } from "../utils/checks.js";

const isKnownPower = (id) => POWERS.some((power) => power.id === id);

/** Position sur le circuit (0 à 54) : un pouvoir ne concerne que des personnages du circuit. */
const isOnCircuit = (value) => isInteger(value, 0, HOME_FRONT);

/** Une cible, avec le résultat calculé par le serveur. */
function readTarget(target, playerIds) {
  expect(isPawnRef(target) && playerIds.includes(target.playerId)
    && isOnCircuit(target.to) && isOnCircuit(target.targetTo)
    && arePawnRefs(target.captured) && arePawnRefs(target.resisted), "cible d'un pouvoir");
  return {
    ...readPawnRef(target),
    to: target.to,
    targetTo: target.targetTo,
    captured: readPawnRefs(target.captured),
    resisted: readPawnRefs(target.resisted),
  };
}

function readPower({ power, pawn, targets }, playerIds) {
  expect(isPawn(pawn) && Array.isArray(targets) && targets.length > 0, "pouvoir");
  const read = targets.map((target) => readTarget(target, playerIds));
  expect(areDistinct(read.map((target) => `${target.playerId}:${target.pawn}`)), "cibles d'un pouvoir");
  return { power, pawn, targets: read };
}

/**
 * Pouvoirs utilisables maintenant (`turn.powers`), un par personnage.
 * @param {unknown} powers
 * @param {number[]} playerIds joueurs de la partie
 * @throws {Error} si la forme est incorrecte
 */
export function readPowers(powers, playerIds) {
  expect(Array.isArray(powers) && powers.every((item) => isObject(item) && typeof item.power === "string"),
    "pouvoirs du tour");
  const known = powers.filter((item) => isKnownPower(item.power)).map((item) => readPower(item, playerIds));
  expect(areDistinct(known.map(({ pawn }) => pawn)), "pouvoirs du tour");
  return known;
}

// `stolen` (Vol à la tire seulement) : la carte volée, pour le voleur et le volé ;
// null pour les autres joueurs, et pour les autres pouvoirs.
const isStolen = (power, stolen) =>
  stolen === null || (power === "steal" && typeof stolen === "string" && stolen.length > 0);

/**
 * Champs propres à un événement `powerUsed`.
 * @returns {object|null} null si mal formé ou si le pouvoir est inconnu
 */
export function readPowerEvent({
  power, pawn, target, from, to, targetFrom, targetTo, captured, resisted, stolen = null,
}) {
  const valid = isKnownPower(power) && isPawn(pawn) && isPawnRef(target)
    && [from, to, targetFrom, targetTo].every(isOnCircuit)
    && arePawnRefs(captured) && arePawnRefs(resisted) && isStolen(power, stolen);
  if (!valid) return null;
  return {
    power, pawn, target: readPawnRef(target), from, to, targetFrom, targetTo,
    captured: readPawnRefs(captured), resisted: readPawnRefs(resisted), stolen,
  };
}
