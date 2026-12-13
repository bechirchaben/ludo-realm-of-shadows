// Comportement du panneau « Dé » : au clic sur « Lancer le dé » (souris,
// Entrée ou Espace), demande un lancer à la source reçue en paramètre, joue
// une courte animation, puis affiche et annonce le résultat.
//
// La source du lancer est injectée : aujourd'hui la démonstration
// (demoRollSource.js), demain l'appel au serveur, qui seul tire le dé. Ce
// module ne tire jamais de valeur : pendant l'animation, les faces défilent
// dans l'ordre (1, 2, 3…), sans hasard.

import {
  DICE_FACES,
  DICE_ROLL_ANIMATION_MS,
  DICE_ROLL_FRAME_MS,
  REDUCED_MOTION_QUERY,
} from "../config/constants.js";
import { readRollResponse, describeRoll, rollErrorMessage } from "./rollResponse.js";
import { showFace, showPips } from "./diceView.js";

const ROLLING_CLASS = "dice--rolling";

/**
 * @param {HTMLElement} panel élément produit par dicePanelStructure
 *   (la source rejette en cas d'échec, avec si possible un `code` du contrat)
 * @param {{rollSource: () => Promise<unknown>, announce: (message: string) => void}} options
 * @returns {() => void} fonction qui retire l'écouteur et arrête les minuteries
 */
export function setupDicePanel(panel, { rollSource, announce }) {
  const dice = panel.querySelector(".dice");
  const button = panel.querySelector(".dice-panel__button");
  const result = panel.querySelector(".dice-panel__result");
  const reducedMotion = window.matchMedia(REDUCED_MOTION_QUERY);

  let shownFace = 0;
  let rolling = false;
  let disposed = false;
  let frameTimer = null;
  let endTimer = null;

  // Pendant le lancer : bouton marqué indisponible. aria-disabled plutôt que
  // disabled : le bouton garde le focus clavier (un bouton disabled le perd) ;
  // la garde `rolling` ignore les clics en trop.
  function setBusy(busy) {
    rolling = busy;
    button.setAttribute("aria-disabled", String(busy));
  }

  function stopAnimation() {
    clearInterval(frameTimer);
    clearTimeout(endTimer);
    frameTimer = null;
    endTimer = null;
    dice.classList.remove(ROLLING_CLASS);
  }

  /** Animation du lancer ; aucune si l'utilisateur réduit les animations. */
  function playAnimation() {
    if (reducedMotion.matches) {
      return Promise.resolve();
    }
    dice.classList.add(ROLLING_CLASS);
    let face = shownFace;
    frameTimer = setInterval(() => {
      face = (face % DICE_FACES) + 1;
      showPips(dice, face);
    }, DICE_ROLL_FRAME_MS);
    return new Promise((resolve) => {
      endTimer = setTimeout(() => {
        stopAnimation();
        resolve();
      }, DICE_ROLL_ANIMATION_MS);
    });
  }

  async function handleClick() {
    if (rolling) return;
    setBusy(true);
    try {
      // On attend la réponse ET la fin de l'animation : le résultat n'est
      // affiché et annoncé qu'une fois, quand le dé s'arrête.
      const [response] = await Promise.all([rollSource(), playAnimation()]);
      if (disposed) return;
      const { roll } = readRollResponse(response);
      const text = describeRoll(roll);
      shownFace = roll.face;
      showFace(dice, shownFace);
      result.textContent = text.result;
      announce(text.announcement);
    } catch (error) {
      if (disposed) return;
      stopAnimation();
      // Le dé reprend la dernière face obtenue ; le message dépend du code
      // d'erreur du contrat (pas votre tour, dé déjà lancé…).
      showFace(dice, shownFace);
      const message = rollErrorMessage(error);
      result.textContent = message;
      announce(message);
      console.error(error);
    } finally {
      if (!disposed) setBusy(false);
    }
  }

  button.addEventListener("click", handleClick);

  return () => {
    disposed = true;
    stopAnimation();
    button.removeEventListener("click", handleClick);
  };
}
