// Calcul du temps restant d'un tour. Module pur. On part du temps donné par le
// serveur et du moment où sa réponse est arrivée, mesuré par performance.now()
// (un chronomètre, pas l'horloge de l'appareil, qui peut être fausse).

import { TIMER_LOW_MS } from "../config/constants.js";
import { plural } from "../utils/words.js";

const MS_PER_SECOND = 1000;

/**
 * @param {{remainingMs: number, receivedAt: number}} start
 * @param {number} now performance.now()
 * @returns {number} temps restant, jamais négatif
 */
export function remainingAt({ remainingMs, receivedAt }, now) {
  return Math.max(0, remainingMs - (now - receivedAt));
}

/** Secondes affichées : arrondies au-dessus, 0 seulement quand tout est fini. */
export const secondsLeft = (ms) => Math.ceil(ms / MS_PER_SECOND);

export const isLow = (ms) => ms <= TIMER_LOW_MS;

/** Alerte lue quand il reste peu de temps (annonceur de l'écran, fenêtre des attaques). */
export const lowTimeText = (seconds) => `Plus que ${plural(seconds, "seconde")}.`;

/** Part du temps restant, de 0 à 1, pour la barre. */
export const remainingRatio = (ms, durationMs) => Math.min(1, ms / durationMs);
