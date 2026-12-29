// Outils communs aux modules qui lisent les réponses du serveur (docs/api.md) :
// refuser une réponse hors contrat, reconnaître un texte, une face, une position ou
// un personnage. Module pur.

import { CHARACTERS, DICE_FACES, HOME_FRONT } from "../config/constants.js";
import { isId, isInteger, isObject } from "../utils/checks.js";

/** Refuse une réponse hors contrat. @throws {Error} si la condition est fausse */
export function expect(condition, what) {
  if (!condition) throw new Error(`Réponse hors contrat (docs/api.md) : ${what}.`);
}

/** Toutes les valeurs sont différentes. */
export const areDistinct = (values) => new Set(values).size === values.length;

/** Texte non vide. */
export const isText = (value) => typeof value === "string" && value.length > 0;

/** Nom d'une carte : un texte non vide (une carte inconnue de l'écran est triée ensuite). */
export const isCardName = isText;

/** Face du dé : 1 à 6. */
export const isFace = (value) => isInteger(value, 1, DICE_FACES);

/** Position sur le circuit, depuis la sortie de base du joueur : 0 à 54. */
export const isOnCircuit = (value) => isInteger(value, 0, HOME_FRONT);

/** Numéro d'un personnage dans son camp : 0 à 3. */
export const isPawn = (value) => isInteger(value, 0, CHARACTERS.length - 1);

// Personnage désigné : { playerId, pawn }.
export const isPawnRef = (item) => isObject(item) && isId(item.playerId) && isPawn(item.pawn);
export const arePawnRefs = (list) => Array.isArray(list) && list.every(isPawnRef);
/** Garde seulement les deux champs connus. */
export const readPawnRef = ({ playerId, pawn }) => ({ playerId, pawn });
export const readPawnRefs = (list) => list.map(readPawnRef);
