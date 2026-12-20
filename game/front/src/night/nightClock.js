// Compteur du Tour Nocturne, visible de tous dans le panneau du tour : « Nuit dans
// 3 tours » le jour, « Nuit : encore 2 tours » la nuit (components/_night-clock.scss).
// Pas de région aria-live : on le lit en parcourant la page, et le passage du jour à la
// nuit est annoncé une fois par l'annonceur. Rien à afficher hors d'une partie en cours.

import { Icon } from "../board/icons.js";
import { clockText } from "./nightMessages.js";

/**
 * Composant.
 * @param {{clock: {phase: string, roundsLeft: number}|null}} props `game.clock`
 */
export function NightClock({ clock }) {
  if (!clock) return null;
  return {
    tag: "p",
    props: { class: `night-clock night-clock--${clock.phase}` },
    children: [
      {
        tag: "span",
        props: { class: "night-clock__icon", "aria-hidden": "true" },
        children: [{ tag: Icon, props: { name: clock.phase === "night" ? "moon" : "sun" } }],
      },
      clockText(clock),
    ],
  };
}
