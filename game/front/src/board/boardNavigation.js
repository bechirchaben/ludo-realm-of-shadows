// Navigation au clavier sur le plateau (« roving tabindex ») :
// - un seul arrêt du plateau est dans l'ordre de tabulation (tabindex 0) : la
//   touche Tab entre dans le plateau puis en sort en un seul pas ;
// - les flèches déplacent le focus vers le prochain arrêt dans cette
//   direction sur la grille (on saute les zones sans arrêt) ;
// - Entrée, Espace ou un clic appellent onActivate(arrêt, événement) : jouer le
//   personnage qui s'y trouve, ou afficher et annoncer son contenu.
// Un arrêt est un élément qui porte data-row, data-col et data-span.

import { GRID_SIZE } from "../config/constants.js";

// Sélecteur des arrêts du clavier (cases, emplacements de base, centre).
export const STOP_SELECTOR = "[data-row]";

// Déplacement (ligne, colonne) de chaque flèche.
const DIRECTIONS = Object.freeze({
  ArrowUp: [-1, 0],
  ArrowDown: [1, 0],
  ArrowLeft: [0, -1],
  ArrowRight: [0, 1],
});

const cellKey = (row, col) => `${row},${col}`;

/** Zone occupée par un arrêt (coin haut-gauche et côté, en cases). */
function readArea(stop) {
  return {
    row: Number(stop.dataset.row),
    col: Number(stop.dataset.col),
    span: Number(stop.dataset.span),
  };
}

/**
 * Active la navigation au clavier dans le plateau.
 * @param {HTMLElement} board
 * @param {{onActivate: (stop: HTMLElement, event: MouseEvent) => void}} options
 * @returns {() => void} fonction qui retire les écouteurs
 */
export function setupBoardNavigation(board, { onActivate }) {
  const stops = [...board.querySelectorAll(STOP_SELECTOR)];
  if (stops.length === 0) {
    return () => {};
  }

  // Chaque case de la grille pointe vers l'arrêt qui la couvre (un
  // emplacement de base ou la Zone de Victoire couvrent plusieurs cases).
  const stopsByCell = new Map();
  for (const stop of stops) {
    const { row, col, span } = readArea(stop);
    for (let dr = 0; dr < span; dr++) {
      for (let dc = 0; dc < span; dc++) {
        stopsByCell.set(cellKey(row + dr, col + dc), stop);
      }
    }
  }

  let current = stops[0];
  current.tabIndex = 0;

  function makeCurrent(stop) {
    if (stop === current) return;
    current.tabIndex = -1;
    stop.tabIndex = 0;
    current = stop;
  }

  /** Prochain arrêt dans une direction, en partant du milieu de l'arrêt. */
  function findNext(stop, [rowStep, colStep]) {
    const { row, col, span } = readArea(stop);
    const middle = Math.floor(span / 2);
    let nextRow = row + middle + rowStep;
    let nextCol = col + middle + colStep;
    while (nextRow >= 0 && nextRow < GRID_SIZE && nextCol >= 0 && nextCol < GRID_SIZE) {
      const candidate = stopsByCell.get(cellKey(nextRow, nextCol));
      if (candidate && candidate !== stop) {
        return candidate;
      }
      nextRow += rowStep;
      nextCol += colStep;
    }
    return null;
  }

  function handleKeydown(event) {
    // Les raccourcis avec modificateur restent au navigateur.
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const stop = event.target.closest(STOP_SELECTOR);
    if (!stop) return;

    if (Object.hasOwn(DIRECTIONS, event.key)) {
      // Empêche aussi le défilement de la page par les flèches.
      event.preventDefault();
      const next = findNext(stop, DIRECTIONS[event.key]);
      if (next) {
        makeCurrent(next);
        next.focus();
      }
    }
  }

  // Activation : les arrêts sont des <button>, le navigateur envoie donc un
  // « click » pour la souris, Entrée, Espace et les lecteurs d'écran en mode
  // navigation (NVDA, JAWS), qui n'envoient pas toujours de touche.
  function handleClick(event) {
    const stop = event.target.closest(STOP_SELECTOR);
    if (stop) {
      makeCurrent(stop);
      onActivate(stop, event);
    }
  }

  // Un clic (ou un retour au plateau) déplace aussi l'arrêt courant : Tab
  // ramènera au dernier arrêt utilisé.
  function handleFocusIn(event) {
    const stop = event.target.closest(STOP_SELECTOR);
    if (stop) makeCurrent(stop);
  }

  board.addEventListener("keydown", handleKeydown);
  board.addEventListener("click", handleClick);
  board.addEventListener("focusin", handleFocusIn);

  return () => {
    board.removeEventListener("keydown", handleKeydown);
    board.removeEventListener("click", handleClick);
    board.removeEventListener("focusin", handleFocusIn);
  };
}
