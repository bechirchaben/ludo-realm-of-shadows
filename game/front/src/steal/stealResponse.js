// Lecture du Vol à la main pleine (docs/api.md, règle 39) : le choix qui attend
// (`turn.stealChoice`) et l'événement `stealResolved`. Module pur, vérifié par
// steal.check.js. Tolérant : un serveur d'avant cette règle n'envoie ni l'un ni l'autre.

import { expect } from "../api/readHelpers.js";
import { isBoolean, isObject } from "../utils/checks.js";

const isCardName = (value) => typeof value === "string" && value.length > 0;
const cardOrNull = (value) => value === null || isCardName(value);

/**
 * Choix en attente, ou null. La carte volée n'est donnée qu'au Voleur (`card`) ; les
 * autres reçoivent `{ card: null }`. Pendant le choix, rien d'autre n'est proposé.
 * @param {unknown} choice `turn.stealChoice` (absent : null)
 * @param {{isMine: boolean, step: string, offers: number}} turn offers : cartes et pouvoirs proposés
 * @returns {{card: string|null}|null}
 */
export function readStealChoice(choice, { isMine, step, offers }) {
  if (choice === undefined || choice === null) return null;
  expect(isObject(choice) && (isMine ? isCardName(choice.card) : choice.card === null), "choix du Vol");
  expect(step === "roll" && offers === 0, "choix du Vol pendant le tour");
  return { card: choice.card };
}

/**
 * `stealResolved` : `kept` (la carte volée est gardée), `dropped` (la carte jetée, pour
 * le Voleur seul), `stolen` (la carte volée, pour le Voleur et le volé), `automatic`
 * (temps écoulé : la carte volée part à la défausse).
 */
function readStealResolved({ kept, dropped = null, stolen = null, automatic = false }) {
  const valid = isBoolean(kept) && isBoolean(automatic) && !(automatic && kept)
    && cardOrNull(dropped) && cardOrNull(stolen);
  return valid ? { kept, dropped, stolen, automatic } : null;
}

export const STEAL_EVENT_READERS = Object.freeze({ stealResolved: readStealResolved });
