// Héros pris dans un piège (`trapTriggered`) : ce que le plateau doit jouer. Module
// pur, vérifié par game/gameView.check.js ; la demande est écrite dans le store
// (`trapHit`, game/gameStore.js) et jouée par board/pawnHit.js.
//   fall   Fosse piégée : le héros s'enfonce dans sa case, puis remonte, sonné
//   shake  Case à pics : il tremble avec un éclair (puis il recule, par un glissement)
//   flash  sans animation (réduite, onglet caché, retard) : la case clignote, rien ne bouge
// Rien n'est décidé ici : où va le héros, et s'il perd son tour, c'est le serveur qui le dit.

import { TRAP_FALL_MS, TRAP_FLASH_MS, TRAP_SHAKE_MS } from "../config/constants.js";
import { circuitPlace } from "../board/pawnPath.js";
import { findPlayer } from "../game/gameState.js";

const MOTION_MS = Object.freeze({ fall: TRAP_FALL_MS, shake: TRAP_SHAKE_MS, flash: TRAP_FLASH_MS });

/** Mouvement du héros selon la carte du piège. */
export const trapMotion = ({ card }) => (card === "pitTrap" ? "fall" : "shake");

/** Durée de ce mouvement (le recul d'une Case à pics est compté à part). */
export const trapHitMs = (event) => (event.hidden ? 0 : MOTION_MS[trapMotion(event)]);

/**
 * Demande d'animation pour le plateau, ou null si la victime est inconnue.
 * @param {object} event trapTriggered (docs/api.md)
 * @param {object} game état de la partie
 * @param {"fall"|"shake"|"flash"} motion
 * @returns {{campId: string, pawn: number, place: string, motion: string, ms: number}|null}
 *   place : case du piège sur le plateau
 */
export function trapHit(event, game, motion = trapMotion(event)) {
  const victim = findPlayer(game, event.playerId);
  if (!victim || event.hidden) return null; // caché par la nuit : ni héros ni case connus
  return { campId: victim.camp, pawn: event.pawn, place: circuitPlace(event.square), motion, ms: MOTION_MS[motion] };
}
