// Vue du dé et de son panneau : structures pour le moteur generateStructure
// du framework JS, et mise à jour de la face affichée.
//
// Le dé est une grille 3 × 3 dessinée en HTML/CSS : 7 emplacements de points
// (coins, milieux des côtés gauche et droit, centre). La face est donnée par
// l'attribut data-face ; le Sass (components/_dice.scss) montre les points de
// chaque face, placés comme sur un vrai dé. Les points sont décoratifs : le nom
// accessible du dé (« Dé : 4 ») donne la valeur.

import { DICE_ROLL_ANIMATION_MS } from "../config/constants.js";
import { diceLabel, NO_RESULT_TEXT } from "./rollResponse.js";

// Emplacements des points : haut-gauche, haut-droite, milieu-gauche, centre,
// milieu-droite, bas-gauche, bas-droite.
const PIP_POSITIONS = Object.freeze(["tl", "tr", "ml", "c", "mr", "bl", "br"]);

// Face du dé avant le premier lancer : aucun point.
const NO_FACE = 0;

/** Structure du dé, sans face. */
function diceStructure() {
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

/**
 * Structure du panneau « Dé » : titre, dé, bouton, résultat, mention de démo.
 * @param {{id: string, titleId: string}} options identifiants à relier
 */
export function dicePanelStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "dice-panel", "aria-labelledby": titleId },
    children: [
      { tag: "h2", props: { id: titleId, class: "dice-panel__title" }, children: ["Dé"] },
      diceStructure(),
      {
        tag: "button",
        props: { type: "button", class: "button button--primary dice-panel__button" },
        children: ["Lancer le dé"],
      },
      // Résultat visible. Ce n'est pas une région aria-live : l'annonceur de
      // l'écran lit déjà le résultat (pas de double lecture).
      { tag: "p", props: { class: "dice-panel__result" }, children: [NO_RESULT_TEXT] },
      {
        tag: "p",
        props: { class: "dice-panel__notice" },
        children: ["Démo : résultat tiré par le navigateur en attendant le serveur"],
      },
    ],
  };
}

/** Change seulement les points affichés (étapes de l'animation). */
export function showPips(dice, face) {
  dice.dataset.face = String(face);
}

/** Affiche une face définitive : points et nom accessible. */
export function showFace(dice, face) {
  showPips(dice, face);
  dice.setAttribute("aria-label", diceLabel(face));
}
