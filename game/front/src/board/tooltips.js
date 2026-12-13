// Infobulles du plateau : elles s'affichent en CSS (survol ou focus, voir
// components/_board-stop.scss). Ce module ajoute la fermeture par la touche Échap,
// exigée pour un contenu qui apparaît au survol (RGAA 10.13, WCAG 1.4.13) :
// l'infobulle reste fermée jusqu'à ce que le focus ou la souris passe sur
// un autre élément du plateau.

import { STOP_SELECTOR } from "./boardNavigation.js";

const DISMISSED_CLASS = "board--tooltips-dismissed";

/**
 * @param {HTMLElement} board
 * @returns {() => void} fonction qui retire les écouteurs
 */
export function setupTooltipDismissal(board) {
  let hoveredStop = null;

  function handleKeydown(event) {
    if (event.key === "Escape") {
      board.classList.add(DISMISSED_CLASS);
    }
  }

  function showAgain() {
    board.classList.remove(DISMISSED_CLASS);
  }

  function handlePointerOver(event) {
    const stop = event.target.closest(STOP_SELECTOR);
    if (stop !== hoveredStop) {
      hoveredStop = stop;
      showAgain();
    }
  }

  // Échap est écouté sur tout le document : la souris peut survoler un pion
  // alors que le focus est ailleurs.
  document.addEventListener("keydown", handleKeydown);
  board.addEventListener("focusin", showAgain);
  board.addEventListener("pointerover", handlePointerOver);

  return () => {
    document.removeEventListener("keydown", handleKeydown);
    board.removeEventListener("focusin", showAgain);
    board.removeEventListener("pointerover", handlePointerOver);
  };
}
