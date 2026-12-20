// Lecture du Tour Nocturne (docs/api.md, règles 30 à 37) : le jour et la nuit
// (`clock`), les personnages cachés (`hidden`) et l'événement `phaseChanged`. Module
// pur, vérifié par night.check.js. Un serveur d'avant la nuit n'envoie ni `clock` ni
// `hidden` : absents, ils valent « pas de nuit » et « visible ».

import { DAY_ROUNDS, NIGHT_ROUNDS, PHASES } from "../config/constants.js";
import { expect } from "../api/readHelpers.js";
import { isBoolean, isInteger, isObject } from "../utils/checks.js";

const MAX_ROUNDS = Object.freeze({ day: DAY_ROUNDS, night: NIGHT_ROUNDS });

/**
 * Jour et nuit : { phase, round, roundsLeft }, ou null hors d'une partie en cours.
 * `roundsLeft` : tours complets restants dans cette phase, celui en cours compris.
 */
export function readClock(clock) {
  if (clock === undefined || clock === null) return null;
  expect(isObject(clock) && PHASES.includes(clock.phase) && isInteger(clock.round, 1)
    && isInteger(clock.roundsLeft, 1, MAX_ROUNDS[clock.phase]), "jour et nuit");
  return { phase: clock.phase, round: clock.round, roundsLeft: clock.roundsLeft };
}

/** Vrai, faux ou absent (faux) : champ `hidden` d'un personnage ou d'un événement. */
export function readHidden(hidden) {
  if (hidden === undefined) return false;
  expect(isBoolean(hidden), "personnage caché");
  return hidden;
}

/** Vrai si c'est la nuit dans cet état. */
export const isNight = (game) => game.clock?.phase === "night";

/** Lecteurs des événements du Tour Nocturne, à joindre à ceux de api/responses.js. */
export const NIGHT_EVENT_READERS = Object.freeze({
  // `playerId` : celui dont le tour commence.
  phaseChanged: ({ phase, round }) => (PHASES.includes(phase) && isInteger(round, 1) ? { phase, round } : null),
});
