// Lecture des pièges envoyés par le serveur (docs/api.md, « Pièges », règles 24 à 29) :
// `players[].skipNext`, `traps`, les cases permises d'une carte piège (`squares`) et les
// événements `trapSet`, `trapTriggered`, `turnSkipped`. Module pur, vérifié par
// traps.check.js. Information cachée : `traps` ne contient que MES pièges, et
// `trapSet` ne dit la carte et la case qu'à celui qui l'a posé.

import { CIRCUIT_LENGTH, HOME_FRONT } from "../config/constants.js";
import { areDistinct, expect, isPawn } from "../api/readHelpers.js";
import { findCard } from "../cards/cardList.js";
import { isBoolean, isId, isInteger, isObject } from "../utils/checks.js";

/** Case commune du circuit : 0 à 55, la même pour tous les joueurs. */
export const isSquare = (value) => isInteger(value, 0, CIRCUIT_LENGTH - 1);

/** Vrai pour une carte piège connue de l'écran (cards/cardList.js). */
export const isTrapCard = (id) => findCard(id)?.kind === "trap";

const isOnCircuit = (value) => isInteger(value, 0, HOME_FRONT);

/** `skipNext` d'un joueur : il est tombé dans une Fosse piégée, son prochain tour sera sauté. */
export function readSkipNext({ skipNext }) {
  expect(isBoolean(skipNext), "tour sauté d'un joueur");
  return { skipNext };
}

/**
 * Mes pièges posés, rangés par case. Une carte piège que l'écran ne connaît pas
 * (ajoutée plus tard) est laissée de côté.
 * @returns {Array<{card: string, square: number}>}
 */
export function readTraps(traps) {
  expect(Array.isArray(traps) && traps.every((trap) => isObject(trap) && typeof trap.card === "string"
    && isSquare(trap.square)), "pièges");
  const known = traps.filter((trap) => isTrapCard(trap.card)).map(({ card, square }) => ({ card, square }));
  expect(areDistinct(known.map(({ square }) => square)), "pièges");
  return known;
}

/**
 * Cases où je peux poser une carte piège (`turn.cards[].squares`), ou null si la liste
 * est vide (rien à choisir : la carte n'est pas proposée).
 */
export function readSquares(squares) {
  expect(Array.isArray(squares) && squares.every(isSquare) && areDistinct(squares), "cases d'un piège");
  return squares.length > 0 ? [...squares] : null;
}

/** Lecteurs des événements de pièges, à joindre à ceux de api/responses.js. */
export const TRAP_EVENT_READERS = Object.freeze({
  // `card` et `square` : pour celui qui pose seulement ; null pour les autres.
  trapSet: ({ card, square }) => {
    if (card === null && square === null) return { card: null, square: null };
    return isTrapCard(card) && isSquare(square) ? { card, square } : null;
  },
  // Visible de tous. `playerId` : la victime ; `ownerId` : celui qui l'avait posé. La nuit,
  // ni la case ni le héros ne sont dits aux autres joueurs (`hidden`, règle 33).
  trapTriggered: ({ ownerId, card, square, pawn, from, to, turnLost, hidden = false }) => {
    const known = isId(ownerId) && isTrapCard(card) && isBoolean(turnLost);
    if (hidden === true) {
      const valid = known && [square, pawn, from, to].every((value) => value === null);
      return valid ? { ownerId, card, square, pawn, from, to, turnLost, hidden } : null;
    }
    const valid = known && hidden === false && isSquare(square) && isPawn(pawn)
      && isOnCircuit(from) && isOnCircuit(to) && to <= from;
    return valid ? { ownerId, card, square, pawn, from, to, turnLost, hidden } : null;
  },
  turnSkipped: () => ({}),
});
