// Le plateau pendant le Tour Nocturne : son nom pour les lecteurs d'écran et ses classes
// (components/_board.scss). La nuit, le plateau est sombre avec des chemins néon, quel que
// soit le thème du site ; au passage, un fondu doux (coupé sous « réduire les
// animations »). Module pur, vérifié par night.check.js.

const LABELS = Object.freeze({
  day: "Plateau de jeu",
  night: "Plateau de jeu, de nuit\u00a0: seuls vos héros sont visibles sur le circuit et dans les couloirs",
});

/** Nom du plateau. @param {string|null} phase `clock.phase`, null hors d'une partie */
export const boardLabel = (phase) => LABELS[phase] ?? LABELS.day;

/**
 * Passage à animer entre deux états affichés : « dusk » (la nuit tombe), « dawn » (le
 * jour se lève), ou null (premier affichage, ou rien n'a changé).
 */
export function phaseShift(before, after) {
  if (!before || !after || before === after) return null;
  return after === "night" ? "dusk" : "dawn";
}

/** Classes du plateau pour la phase et le dernier passage. */
export const phaseClasses = (phase, shift) => [phase === "night" && "board--night", shift && `board--${shift}`];
