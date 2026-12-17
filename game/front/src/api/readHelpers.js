// Outils communs aux modules qui lisent les réponses du serveur (docs/api.md) :
// refuser une réponse hors contrat, reconnaître un personnage. Module pur.

import { CHARACTERS } from "../config/constants.js";
import { isId, isInteger, isObject } from "../utils/checks.js";

/** Refuse une réponse hors contrat. @throws {Error} si la condition est fausse */
export function expect(condition, what) {
  if (!condition) throw new Error(`Réponse hors contrat (docs/api.md) : ${what}.`);
}

/** Toutes les valeurs sont différentes. */
export const areDistinct = (values) => new Set(values).size === values.length;

/** Numéro d'un personnage dans son camp : 0 à 3. */
export const isPawn = (value) => isInteger(value, 0, CHARACTERS.length - 1);

// Personnage désigné : { playerId, pawn }.
export const isPawnRef = (item) => isObject(item) && isId(item.playerId) && isPawn(item.pawn);
export const arePawnRefs = (list) => Array.isArray(list) && list.every(isPawnRef);
/** Garde seulement les deux champs connus. */
export const readPawnRef = ({ playerId, pawn }) => ({ playerId, pawn });
export const readPawnRefs = (list) => list.map(readPawnRef);
