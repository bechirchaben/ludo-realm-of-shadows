// Vue du dé : structure pour le moteur generateStructure du framework JS, mise
// à jour de la face affichée et animation du lancer.
//
// Le dé est une grille 3 × 3 dessinée en HTML/CSS : 7 emplacements de points
// (coins, milieux des côtés gauche et droit, centre). La face est donnée par
// l'attribut data-face ; le Sass (components/_dice.scss) montre les points de
// chaque face, placés comme sur un vrai dé. Les points sont décoratifs : le nom
// accessible du dé (« Dé : 4 ») donne la valeur.

import { DICE_FACES, DICE_ROLL_ANIMATION_MS, DICE_ROLL_FRAME_MS } from "../config/constants.js";
import { wait } from "../utils/wait.js";
import { diceLabel } from "./rollResponse.js";

// Emplacements des points : haut-gauche, haut-droite, milieu-gauche, centre,
// milieu-droite, bas-gauche, bas-droite.
const PIP_POSITIONS = Object.freeze(["tl", "tr", "ml", "c", "mr", "bl", "br"]);

// Face du dé avant le premier lancer : aucun point.
export const NO_FACE = 0;

const ROLLING_CLASS = "dice--rolling";

/** Structure du dé, sans face. */
export function diceStructure() {
  return {
    tag: "div",
    props: {
      class: "dice",
      role: "img",
      "aria-label": diceLabel(NO_FACE),
      dataFace: String(NO_FACE),
      // Durée de l'animation, lue par le Sass : une seule valeur, dans constants.js.
      style: `--dice-roll-duration: ${DICE_ROLL_ANIMATION_MS}ms`,
    },
    children: PIP_POSITIONS.map((position) => ({
      tag: "span",
      props: { class: `dice__pip dice__pip--${position}`, "aria-hidden": "true" },
    })),
  };
}

/** Affiche une face : points et nom accessible. */
export function showFace(dice, face) {
  dice.dataset.face = String(face);
  dice.setAttribute("aria-label", diceLabel(face));
}

/**
 * Fait rouler le dé jusqu'à la face donnée par le serveur. Pendant le lancer,
 * les faces défilent dans l'ordre (1, 2, 3…) : rien n'est tiré au hasard ici.
 * @param {HTMLElement} dice
 * @param {number} face
 * @param {AbortSignal} signal interrompt l'animation : la face s'affiche aussitôt
 */
export async function rollTo(dice, face, signal) {
  dice.classList.add(ROLLING_CLASS);
  let shown = Number(dice.dataset.face);
  const frames = setInterval(() => {
    shown = (shown % DICE_FACES) + 1;
    dice.dataset.face = String(shown);
  }, DICE_ROLL_FRAME_MS);
  await wait(DICE_ROLL_ANIMATION_MS, signal);
  clearInterval(frames);
  dice.classList.remove(ROLLING_CLASS);
  showFace(dice, face);
}
