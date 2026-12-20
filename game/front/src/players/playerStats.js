// Compte des personnages d'un joueur par zone, et sa mise en phrase.
// Module pur, vérifié par playerStats.check.js.

import { zoneOf } from "../board/pawnPath.js";

/**
 * Un héros caché par la nuit (`hidden`) est sur le circuit ou dans son couloir : « en chemin ».
 * @param {Array<{progress: number|null, hidden?: boolean}>} pawns
 * @returns {{stable: number, path: number, finished: number}}
 */
export function countPawns(pawns) {
  const counts = { stable: 0, path: 0, finished: 0 };
  for (const pawn of pawns) counts[pawn.hidden ? "path" : zoneOf(pawn.progress)] += 1;
  return counts;
}

/** Ex. « 2 à l'écurie, 1 en chemin, 1 arrivé ». */
export function describeCounts({ stable, path, finished }) {
  return `${stable} à l'écurie, ${path} en chemin, ${finished} arrivé${finished > 1 ? "s" : ""}`;
}

/** Rang en lettres : 1 → « 1er », 2 → « 2e ». */
export const rankLabel = (rank) => (rank === 1 ? "1er" : `${rank}e`);
