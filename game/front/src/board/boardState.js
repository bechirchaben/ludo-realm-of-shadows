// Place des personnages affichés sur le plateau : module pur, vérifié par
// boardState.check.js. Pendant un déplacement, l'écran est en retard sur l'état du
// serveur : c'est pour cela que le plateau garde ses propres places.
//
// Un personnage : { key, campId, pawn, characterId, place, arrival, isMoving, shielded }.
//   place     sa case, ex. "circuit-12" (board/pawnPath.js) ; null : adversaire caché
//             par la nuit (règle 31), il n'est dessiné nulle part
//   shielded  protégé par un Mage, dit par le serveur (docs/api.md, règle 15)
//   arrival   numéro d'arrivée sur sa case : le dernier arrivé est affiché en dernier
//   isMoving  il se déplace : affiché au-dessus des autres
// Aucune fonction ne modifie la liste reçue : elle en rend une autre.

import { placeOf } from "./pawnPath.js";

/** Nom unique d'un personnage, ex. « red:0 ». */
export const pawnKey = (campId, pawn) => `${campId}:${pawn}`;

/** Change un personnage de case. Déjà sur cette case : il y garde son rang. */
function put(pawns, key, place) {
  const arrival = Math.max(...pawns.map((pawn) => pawn.arrival)) + 1;
  return pawns.map((pawn) =>
    (pawn.key !== key || pawn.place === place ? pawn : { ...pawn, place, arrival }));
}

/**
 * Places selon l'état du serveur, qui a toujours le dernier mot : personne ne se
 * déplace plus, et les camps absents n'ont plus de personnages.
 * @param {object[]} pawns personnages affichés
 * @param {object[]} players joueurs qui ont des personnages sur le plateau
 */
export function syncPawns(pawns, players) {
  const camps = players.map((player) => player.camp);
  let next = pawns
    .filter((pawn) => camps.includes(pawn.campId))
    .map((pawn) => ({ ...pawn, isMoving: false }));
  for (const { camp, pawns: states } of players) {
    for (const { pawn, character, progress, shielded, hidden } of states) {
      const key = pawnKey(camp, pawn);
      if (!next.some((other) => other.key === key)) {
        next.push({ key, campId: camp, pawn, characterId: character, place: null, arrival: 0, isMoving: false });
      }
      next = put(next, key, hidden ? null : placeOf(camp, pawn, progress))
        .map((other) => (other.key === key ? { ...other, shielded } : other));
    }
  }
  return next;
}

/**
 * Déplace des personnages d'une étape.
 * @param {object[]} pawns personnages affichés
 * @param {Array<{campId: string, pawn: number, progress: number|null}>} slides
 */
export function movePawns(pawns, slides) {
  return slides.reduce((list, { campId, pawn, progress }) => {
    const key = pawnKey(campId, pawn);
    const moving = list.map((other) => (other.key === key ? { ...other, isMoving: true } : other));
    return put(moving, key, placeOf(campId, pawn, progress));
  }, pawns);
}

/**
 * Ajoute à chacun `movable` : vrai si le joueur peut le choisir maintenant.
 * @param {object[]} pawns
 * @param {Array<{campId: string, pawn: number}>} choices
 */
export const markMovable = (pawns, choices) => pawns.map((pawn) => ({
  ...pawn,
  movable: choices.some((choice) => pawnKey(choice.campId, choice.pawn) === pawn.key),
}));

/**
 * Camps qui tiennent un blocage sur une case : deux personnages ou plus d'un même
 * camp, sur le circuit. Simple affichage : c'est le serveur qui interdit le passage.
 * Un personnage en déplacement ne compte pas, il ne fait peut-être que passer.
 * @param {{kind?: string}} stop case du modèle (boardModel.js)
 * @param {object[]} pawns personnages de cette case
 * @returns {string[]} noms des camps, sans répétition
 */
export function blockadeCamps(stop, pawns) {
  if (stop.kind !== "circuit") return [];
  const camps = pawns.filter((pawn) => !pawn.isMoving).map((pawn) => pawn.campId);
  return [...new Set(camps.filter((camp, index) => camps.indexOf(camp) !== index))];
}

/** Personnages d'une case, toujours nommés dans le même ordre. */
export const pawnsAt = (pawns, place) => pawns.filter((pawn) => pawn.place === place);

/** Les mêmes, du premier au dernier arrivé : leur ordre à l'écran. */
export const byArrival = (pawns) => [...pawns].sort((a, b) => a.arrival - b.arrival);
