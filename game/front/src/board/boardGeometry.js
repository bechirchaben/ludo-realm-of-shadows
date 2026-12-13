// Géométrie du plateau : module pur (aucun accès au DOM), qui ne produit que
// des données (lignes et colonnes de la grille, comptées à partir de 0 depuis
// le coin haut-gauche). Vérifié par boardGeometry.check.js (lancé avec node).
//
// Principe : on décrit le quart du plateau qui appartient au camp rouge (en
// haut à gauche), puis on obtient les trois autres camps en le tournant d'un
// quart de tour dans le sens horaire, autant de fois que nécessaire.

import {
  GRID_SIZE,
  BASE_SIZE,
  ARM_WIDTH,
  CAMPS,
  CELLS_PER_CAMP,
  CIRCUIT_LENGTH,
  HOME_PATH_LENGTH,
  HOME_ENTRY_OFFSET,
  SAFE_OFFSETS,
  CHARACTERS,
  BASE_SLOTS,
  SLOT_SIZE,
} from "../config/constants.js";

// Index de la dernière ligne (ou colonne) de la grille.
const LAST_LINE = GRID_SIZE - 1;

// Ligne (ou colonne) du milieu : celle des chemins de finition.
const MIDDLE_LINE = LAST_LINE / 2;

// Première case d'un bras après le bord du plateau : la case du bord, au bout
// du bras, appartient au quart du camp précédent.
const FIRST_ARM_CELL = 1;

/**
 * Tourne une case d'un quart de tour dans le sens horaire, `times` fois.
 * @param {{row: number, col: number}} cell
 * @param {number} times
 * @returns {{row: number, col: number}}
 */
export function rotateClockwise(cell, times) {
  let { row, col } = cell;
  for (let turn = 0; turn < times; turn++) {
    [row, col] = [col, LAST_LINE - row];
  }
  return { row, col };
}

/**
 * Tourne une zone carrée (coin haut-gauche + côté) : le coin haut-gauche de la
 * zone tournée est le plus petit des deux coins opposés une fois tournés.
 * @param {{row: number, col: number, size: number}} area
 * @param {number} times
 */
function rotateArea(area, times) {
  const first = rotateClockwise(area, times);
  const last = rotateClockwise(
    { row: area.row + area.size - 1, col: area.col + area.size - 1 },
    times
  );
  return {
    row: Math.min(first.row, last.row),
    col: Math.min(first.col, last.col),
    size: area.size,
  };
}

/**
 * Les 14 cases du circuit dans le quart du camp rouge, dans l'ordre du
 * parcours (sens horaire). La première est sa case de départ.
 */
function redCircuitQuarter() {
  const cells = [];
  // Bras de gauche, rangée du haut, du bord vers le centre : (6,1) … (6,5).
  for (let col = FIRST_ARM_CELL; col < BASE_SIZE; col++) {
    cells.push({ row: BASE_SIZE, col });
  }
  // Case d'angle, où le chemin tourne : (6,6).
  cells.push({ row: BASE_SIZE, col: BASE_SIZE });
  // Bras du haut, colonne de gauche, du centre vers le bord : (5,6) … (0,6).
  for (let row = BASE_SIZE - 1; row >= 0; row--) {
    cells.push({ row, col: BASE_SIZE });
  }
  // Bout du bras du haut : (0,7) puis (0,8).
  for (let col = BASE_SIZE + 1; col < BASE_SIZE + ARM_WIDTH; col++) {
    cells.push({ row: 0, col });
  }
  return cells;
}

/** Chemin de finition du camp rouge, du bord vers le centre : (7,1) … (7,6). */
function redHomePath() {
  return Array.from({ length: HOME_PATH_LENGTH }, (_, step) => ({
    row: MIDDLE_LINE,
    col: FIRST_ARM_CELL + step,
  }));
}

/** Base du camp rouge : le carré du coin haut-gauche. */
const RED_BASE = Object.freeze({ row: 0, col: 0, size: BASE_SIZE });

/** Centre : une seule case, où se rejoignent les quatre arrivées. */
const CENTER = Object.freeze({ row: MIDDLE_LINE, col: MIDDLE_LINE, size: 1 });

/**
 * Construit toute la géométrie du plateau.
 * @returns {{
 *   size: number,
 *   circuit: Array<{index: number, row: number, col: number}>,
 *   safeIndexes: number[],
 *   center: {row: number, col: number, size: number},
 *   camps: Array<{
 *     id: string, startIndex: number, entryIndex: number,
 *     base: {row: number, col: number, size: number},
 *     slots: Array<{row: number, col: number, size: number, characterId: string}>,
 *     homePath: Array<{row: number, col: number}>
 *   }>
 * }}
 */
export function buildBoardGeometry() {
  const quarter = redCircuitQuarter();
  const homePath = redHomePath();

  // Le quart k du circuit est le quart rouge tourné k fois.
  const circuit = CAMPS.flatMap((_, turns) =>
    quarter.map((cell) => rotateClockwise(cell, turns))
  ).map((cell, index) => ({ index, ...cell }));

  const camps = CAMPS.map((camp, turns) => {
    const startIndex = turns * CELLS_PER_CAMP;
    const base = rotateArea(RED_BASE, turns);
    return {
      id: camp.id,
      startIndex,
      entryIndex: (startIndex + HOME_ENTRY_OFFSET) % CIRCUIT_LENGTH,
      base,
      slots: BASE_SLOTS.map((slot, order) => ({
        row: base.row + slot.row,
        col: base.col + slot.col,
        size: SLOT_SIZE,
        characterId: CHARACTERS[order].id,
      })),
      homePath: homePath.map((cell) => rotateClockwise(cell, turns)),
    };
  });

  const safeIndexes = camps
    .flatMap((camp) => SAFE_OFFSETS.map((offset) => (camp.startIndex + offset) % CIRCUIT_LENGTH))
    .sort((a, b) => a - b);

  return { size: GRID_SIZE, circuit, safeIndexes, center: { ...CENTER }, camps };
}
