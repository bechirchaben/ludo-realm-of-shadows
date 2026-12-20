// Lecture des pouvoirs envoyés par le serveur (docs/api.md : `turn.powers` et
// l'événement `powerUsed`). Module pur, vérifié par powerResponse.check.js.
// L'écran montre ces pouvoirs et leurs résultats tels quels : il ne les recalcule
// jamais. Un pouvoir que l'écran ne connaît pas (constants.js, POWERS) est laissé
// de côté, sans refuser la réponse : le serveur en ajoutera avec les cartes.
// La nuit (règles 33 et 35) : Coup de bouclier à l'aveugle (`blind`, un côté au lieu
// d'une cible) et Échange caché aux autres joueurs (`hidden`).

import { BLIND_SIDES, HOME_FRONT, POWERS } from "../config/constants.js";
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

const isSide = (side) => BLIND_SIDES.includes(side);

/** Coup de bouclier à l'aveugle, la nuit : pas de cible, un côté à choisir (`sides`). */
function readBlindPower({ power, pawn, targets, sides }) {
  expect(power === "shieldBash" && isPawn(pawn) && Array.isArray(targets) && targets.length === 0
    && Array.isArray(sides) && sides.length > 0 && sides.every(isSide) && areDistinct(sides), "coup à l'aveugle");
  return { power, pawn, targets: [], blind: true, sides: [...sides] };
}

function readPower(item, playerIds) {
  if (item.blind === true) return readBlindPower(item);
  const { power, pawn, targets } = item;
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

const orNull = (isValid) => (value) => value === null || isValid(value);
const refsOrNone = (list) => (list === null ? [] : readPawnRefs(list));

/**
 * Coup de bouclier à l'aveugle (règle 35) : le côté frappé ; qui est touché n'est dit
 * qu'au joueur repoussé (`target` et le reste à null pour les autres, Chevalier compris).
 * `from` / `to` : pour le Chevalier seul. `captured` null : liste vide.
 */
function readBlindEvent({ power, pawn, side = null, target, from, to, targetFrom, targetTo, captured, resisted }) {
  const valid = power === "shieldBash" && orNull(isPawn)(pawn) && orNull(isSide)(side)
    && orNull(isPawnRef)(target) && [from, to, targetFrom, targetTo].every(orNull(isOnCircuit))
    && orNull(arePawnRefs)(captured) && orNull(arePawnRefs)(resisted);
  if (!valid) return null;
  return {
    power, pawn, target: target && readPawnRef(target), from, to, targetFrom, targetTo,
    captured: refsOrNone(captured), resisted: refsOrNone(resisted), stolen: null, blind: true, side,
  };
}

/** Échange caché aux autres joueurs, la nuit (règle 33) : ni personnages, ni positions. */
function readHiddenEvent({ power }) {
  if (power !== "swap") return null;
  return {
    power, pawn: null, target: null, from: null, to: null, targetFrom: null, targetTo: null,
    captured: [], resisted: [], stolen: null, hidden: true,
  };
}

/**
 * Champs propres à un événement `powerUsed`.
 * @returns {object|null} null si mal formé ou si le pouvoir est inconnu
 */
export function readPowerEvent(event) {
  if (event.blind === true) return readBlindEvent(event);
  if (event.hidden === true) return readHiddenEvent(event);
  const { power, pawn, target, from, to, targetFrom, targetTo, captured, resisted, stolen = null } = event;
  const valid = isKnownPower(power) && isPawn(pawn) && isPawnRef(target)
    && [from, to, targetFrom, targetTo].every(isOnCircuit)
    && arePawnRefs(captured) && arePawnRefs(resisted) && isStolen(power, stolen);
  if (!valid) return null;
  return {
    power, pawn, target: readPawnRef(target), from, to, targetFrom, targetTo,
    captured: readPawnRefs(captured), resisted: readPawnRefs(resisted), stolen,
  };
}
