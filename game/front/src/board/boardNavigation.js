// Déplacement aux flèches sur le plateau : module pur, vérifié par
// boardNavigation.check.js. Une flèche mène au prochain arrêt dans cette direction ;
// on saute les zones sans arrêt, dont le centre. Un arrêt est une case ou un
// emplacement d'écurie du modèle (boardModel.js), avec row, col et size.

import { GRID_SIZE } from "../config/constants.js";

// Déplacement (ligne, colonne) de chaque flèche.
const DIRECTIONS = Object.freeze({
  ArrowUp: [-1, 0],
  ArrowDown: [1, 0],
  ArrowLeft: [0, -1],
  ArrowRight: [0, 1],
});

const cellKey = (row, col) => `${row},${col}`;

const isInGrid = (line) => line >= 0 && line < GRID_SIZE;

export const isArrow = (key) => Object.hasOwn(DIRECTIONS, key);

/**
 * Chaque case de la grille pointe vers l'arrêt qui la couvre : un emplacement
 * d'écurie en couvre plusieurs.
 * @param {Array<{row: number, col: number, size: number}>} stops
 * @returns {Map<string, object>}
 */
export function createStopGrid(stops) {
  const grid = new Map();
  for (const stop of stops) {
    for (let row = stop.row; row < stop.row + stop.size; row++) {
      for (let col = stop.col; col < stop.col + stop.size; col++) {
        grid.set(cellKey(row, col), stop);
      }
    }
  }
  return grid;
}

/**
 * Arrêt suivant, en partant du milieu de `stop`.
 * @param {Map<string, object>} grid createStopGrid
 * @param {{row: number, col: number, size: number}} stop
 * @param {string} key nom de la flèche
 * @returns {object|null} null : on est au bord du plateau
 */
export function nextStop(grid, stop, key) {
  const [rowStep, colStep] = DIRECTIONS[key];
  const middle = Math.floor(stop.size / 2);
  let row = stop.row + middle + rowStep;
  let col = stop.col + middle + colStep;
  while (isInGrid(row) && isInGrid(col)) {
    const candidate = grid.get(cellKey(row, col));
    if (candidate && candidate !== stop) return candidate;
    row += rowStep;
    col += colStep;
  }
  return null;
}
