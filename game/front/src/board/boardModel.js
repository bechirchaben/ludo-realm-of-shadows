// Modèle d'affichage du plateau : module pur (aucun accès au DOM). À partir de
// la géométrie, il décrit chaque élément à afficher (cases, bases, centre) et
// son nom pour les lecteurs d'écran, en français.
//
// Pour l'instant le plateau est statique : chaque personnage est dans sa base,
// toutes les cases sont vides. Plus tard, l'état de la partie viendra du serveur.

import { CAMPS, CHARACTERS, HOME_PATH_LENGTH } from "../config/constants.js";

const campsById = new Map(CAMPS.map((camp) => [camp.id, camp]));
const charactersById = new Map(CHARACTERS.map((character) => [character.id, character]));

/** Nom complet d'un pion, ex. « Voleur, camp bleu ». */
export function pawnName(characterId, campId) {
  return `${charactersById.get(characterId).name}, camp ${campsById.get(campId).name}`;
}

/**
 * Contenu d'une case en toutes lettres.
 * @param {Array<{characterId: string, campId: string}>} pawns
 */
export function describeContents(pawns) {
  if (pawns.length === 0) {
    return "vide";
  }
  return pawns.map((pawn) => pawnName(pawn.characterId, pawn.campId)).join(", ");
}

/** Côté du centre par lequel arrive un chemin de finition (pour le triangle). */
function sideOfCenter(cell, center) {
  if (cell.row < center.row) return "top";
  if (cell.row >= center.row + center.size) return "bottom";
  if (cell.col < center.col) return "left";
  return "right";
}

/** Cases du circuit, numérotées à partir de 1 pour les joueurs. */
function circuitCells(geometry) {
  const safeIndexes = new Set(geometry.safeIndexes);
  const startCamps = new Map(geometry.camps.map((camp) => [camp.startIndex, camp.id]));

  return geometry.circuit.map((cell) => {
    const campId = startCamps.get(cell.index) ?? null;
    const isSafe = safeIndexes.has(cell.index);
    const parts = [`Case ${cell.index + 1}`];
    if (campId) parts.push(`départ du camp ${campsById.get(campId).name}`);
    if (isSafe) parts.push("case sécurisée");
    parts.push(describeContents([]));
    return {
      kind: "circuit",
      row: cell.row,
      col: cell.col,
      size: 1,
      campId,
      isSafe,
      isStart: campId !== null,
      label: parts.join(", "),
    };
  });
}

/** Cases des chemins de finition. */
function homeCells(geometry) {
  return geometry.camps.flatMap((camp) =>
    camp.homePath.map((cell, step) => ({
      kind: "home",
      row: cell.row,
      col: cell.col,
      size: 1,
      campId: camp.id,
      isSafe: false,
      isStart: false,
      label: `Chemin de finition du camp ${campsById.get(camp.id).name}, `
        + `case ${step + 1} sur ${HOME_PATH_LENGTH}, ${describeContents([])}`,
    }))
  );
}

/** Bases : chaque emplacement contient le personnage qui y démarre. */
function bases(geometry) {
  const characterNames = CHARACTERS.map((character) => character.name).join(", ");
  return geometry.camps.map((camp) => {
    const { base } = camp;
    const slots = camp.slots.map((slot) => ({
      // Position sur le plateau (navigation) et dans la base (affichage).
      row: slot.row,
      col: slot.col,
      localRow: slot.row - base.row,
      localCol: slot.col - base.col,
      size: slot.size,
      campId: camp.id,
      characterId: slot.characterId,
      pawnName: pawnName(slot.characterId, camp.id),
      label: `${pawnName(slot.characterId, camp.id)}, dans sa base`,
    }));
    // Cour de la base : le carré qui entoure tous les emplacements.
    const yardRow = Math.min(...slots.map((slot) => slot.localRow));
    const yardCol = Math.min(...slots.map((slot) => slot.localCol));
    const yardEnd = Math.max(...slots.map((slot) => slot.localRow + slot.size));
    return {
      campId: camp.id,
      campLabel: campsById.get(camp.id).label,
      ...base,
      yard: { row: yardRow, col: yardCol, size: yardEnd - yardRow },
      label: `Base du camp ${campsById.get(camp.id).name} : ${characterNames}`,
      slots,
    };
  });
}

/**
 * Construit le modèle d'affichage du plateau.
 * @param {ReturnType<import("./boardGeometry.js").buildBoardGeometry>} geometry
 */
export function buildBoardModel(geometry) {
  const { center } = geometry;
  return {
    size: geometry.size,
    cells: [...circuitCells(geometry), ...homeCells(geometry)],
    bases: bases(geometry),
    center: {
      ...center,
      label: `Zone de Victoire, ${describeContents([])}`,
      triangles: geometry.camps.map((camp) => ({
        campId: camp.id,
        side: sideOfCenter(camp.homePath[camp.homePath.length - 1], center),
      })),
    },
  };
}
