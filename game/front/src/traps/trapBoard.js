// Les pièges sur le plateau : mes pièges posés (`traps`, la case commune du contrat
// devenant une case du plateau) et les cases permises pendant une pose. Module pur,
// vérifié par traps.check.js. Le plateau les dessine (board/boardView.js) et
// les ajoute au nom des cases, pour les lecteurs d'écran.

import { circuitPlace } from "../board/pawnPath.js";
import { myTrapNote, TRAP_SPOT_NOTE } from "./trapMessages.js";

/**
 * Mes pièges, par case du plateau : « circuit-17 » → « pitTrap ». La case commune
 * (`square`) est l'index de la case du circuit : 0 est le départ du camp rouge.
 * @param {Array<{card: string, square: number}>} traps
 * @returns {Map<string, string>}
 */
export const trapMarks = (traps) => new Map(traps.map(({ card, square }) => [circuitPlace(square), card]));

/**
 * Ce que le nom d'une case dit des pièges, ex. ["votre Fosse piégée"] ou
 * ["case permise pour le piège"].
 * @param {string} place
 * @param {{marks: Map<string, string>, spots: string[]}} traps spots : cases permises pendant une pose
 * @returns {string[]}
 */
export function trapNotes(place, { marks, spots }) {
  const notes = [];
  if (marks.has(place)) notes.push(myTrapNote(marks.get(place)));
  if (spots.includes(place)) notes.push(TRAP_SPOT_NOTE);
  return notes;
}
