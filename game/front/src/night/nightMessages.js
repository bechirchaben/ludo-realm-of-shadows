// Phrases du Tour Nocturne : le compteur des tours, le passage du jour à la nuit
// (bandeau, journal, annonce) et les mots communs aux autres récits (« devant »,
// « impossible la nuit »). Module pur, vérifié par night.check.js. Elles disent ce que
// le serveur a écrit (`clock`, `phaseChanged`) : le compte des tours est le sien.

import { NIGHT_ROUNDS, SHADOW_BONUS } from "../config/constants.js";
import { capitalize, plural } from "../utils/words.js";

/** Raison montrée sur une carte ou une tuile qui vise un héros adverse, la nuit (règle 34). */
export const NIGHT_REASON = "impossible la nuit";

/** Côté frappé par un Coup de bouclier à l'aveugle (règle 35). */
export const SIDE_NAMES = Object.freeze({ ahead: "devant", behind: "derrière" });

/** Pas de l'ombre du Voleur (règle 36), dans un récit et sur un bouton. */
export const SHADOW_STORY = ` au pas de l'ombre (+${SHADOW_BONUS})`;
export const SHADOW_NOTE = ` (pas de l'ombre, +${SHADOW_BONUS})`;

/** Titre du bandeau, ex. « La nuit tombe ». */
export const phaseTitle = (phase) => (phase === "night" ? "La nuit tombe" : "Le jour se lève");

const PHASE_STORIES = Object.freeze({
  night: `vous ne voyez plus que vos héros sur le circuit, pendant ${plural(NIGHT_ROUNDS, "tour")}.`,
  day: "tous les héros sont de nouveau visibles.",
});

/** Ce que change le passage, sous le titre du bandeau. */
export const phaseStory = (phase) => capitalize(PHASE_STORIES[phase]);

/** Journal et annonce, ex. « La nuit tombe : vous ne voyez plus que vos héros… ». */
export const describePhaseEvent = ({ phase }) => `${phaseTitle(phase)}\u00a0: ${PHASE_STORIES[phase]}`;

/**
 * Compteur, visible de tous, ex. « Nuit dans 3 tours », « Nuit : encore 2 tours ».
 * `roundsLeft` compte le tour complet en cours.
 * @param {{phase: string, roundsLeft: number}} clock
 */
export function clockText({ phase, roundsLeft }) {
  if (phase === "night") return roundsLeft > 1 ? `Nuit\u00a0: encore ${plural(roundsLeft, "tour")}` : "Nuit\u00a0: dernier tour";
  return roundsLeft > 1 ? `Nuit dans ${plural(roundsLeft, "tour")}` : "Nuit au prochain tour";
}
