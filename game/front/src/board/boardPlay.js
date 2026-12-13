// Choix d'un personnage directement sur le plateau, à la souris, au doigt ou
// au clavier (flèches puis Entrée). Seuls les personnages que le serveur a
// déclarés jouables répondent ; toute autre case affiche son contenu.

import { setupBoardNavigation, STOP_SELECTOR } from "./boardNavigation.js";

const contains = (rect, x, y) =>
  x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom;

/**
 * @param {HTMLElement} board
 * @param {ReturnType<import("./pawnLayer.js").createPawnLayer>} pawnLayer
 * @param {{
 *   onPlay: (pawn: number) => void,
 *   onAmbiguous: (pawns: number[]) => void,
 *   onInspect: (stop: HTMLElement) => void,
 *   onPreview: (pawn: number|null) => void
 * }} handlers onAmbiguous : plusieurs personnages jouables sur la case
 * @returns {() => void} fonction qui retire les écouteurs
 */
export function setupBoardPlay(board, pawnLayer, handlers) {
  /**
   * Personnage visé par la souris. On compare les positions au lieu de lire
   * event.target : certains navigateurs donnent toujours le bouton entier.
   */
  function pawnUnder(event, candidates) {
    return candidates.find(({ element }) =>
      contains(element.getBoundingClientRect(), event.clientX, event.clientY)
    );
  }

  function handleActivate(stop, event) {
    const candidates = pawnLayer.movableAt(stop);
    if (candidates.length === 0) {
      handlers.onInspect(stop);
      return;
    }
    // detail vaut 0 quand le clic vient du clavier ou d'un lecteur d'écran.
    const fromPointer = event.detail > 0;
    const chosen = candidates.length === 1
      ? candidates[0]
      : fromPointer && pawnUnder(event, candidates);
    if (chosen) {
      handlers.onPlay(chosen.pawn);
    } else {
      handlers.onAmbiguous(candidates.map((candidate) => candidate.pawn));
    }
  }

  // Aperçu de la case d'arrivée au survol et au focus.
  function preview(event) {
    const stop = event.target.closest(STOP_SELECTOR);
    const candidates = stop ? pawnLayer.movableAt(stop) : [];
    const pawn = candidates.length > 1 && event.type === "pointermove"
      ? pawnUnder(event, candidates)
      : candidates[0];
    handlers.onPreview(pawn ? pawn.pawn : null);
  }
  const clearPreview = () => handlers.onPreview(null);

  const removeNavigation = setupBoardNavigation(board, { onActivate: handleActivate });
  board.addEventListener("pointermove", preview);
  board.addEventListener("pointerleave", clearPreview);
  board.addEventListener("focusin", preview);
  board.addEventListener("focusout", clearPreview);

  return () => {
    removeNavigation();
    board.removeEventListener("pointermove", preview);
    board.removeEventListener("pointerleave", clearPreview);
    board.removeEventListener("focusin", preview);
    board.removeEventListener("focusout", clearPreview);
  };
}
