// Modèle d'affichage du plateau : module pur (aucun accès au DOM). À partir de
// la géométrie, il décrit chaque élément à afficher (cases, bases) et
// son nom pour les lecteurs d'écran, en français.
//
// Le plateau lui-même ne change pas pendant une partie : seul le contenu de
// chaque arrêt (les personnages présents) change, et son nom avec (stopLabel).

import { CAMPS, CHARACTERS, HOME_PATH_LENGTH, HOME_PATH_START } from "../config/constants.js";
import { blockadeCamps } from "./boardState.js";
import { basePlace, circuitPlace, homeNumber, homePlace, squareNumber } from "./pawnPath.js";

const campsById = new Map(CAMPS.map((camp) => [camp.id, camp]));
const charactersById = new Map(CHARACTERS.map((character) => [character.id, character]));

/** Nom complet d'un pion, ex. « Voleur, camp bleu ». */
export function pawnName(characterId, campId) {
  return `${charactersById.get(characterId).name}, camp ${campsById.get(campId).name}`;
}

/**
 * Nom d'un personnage du plateau, avec sa protection, ex. « Voleur, camp bleu
 * (protégé par un Mage) ». Pour l'infobulle de sa case.
 * @param {{characterId: string, campId: string, shielded?: boolean}} pawn
 */
export const pawnLabel = (pawn) =>
  pawnName(pawn.characterId, pawn.campId) + (pawn.shielded ? " (protégé par un Mage)" : "");

/**
 * Contenu d'une case en toutes lettres, ex. « Voleur, camp bleu (protégé par un
 * Mage, jouable) ».
 * @param {Array<{characterId: string, campId: string, shielded?: boolean, movable?: boolean}>} pawns
 */
export function describeContents(pawns) {
  if (pawns.length === 0) {
    return "vide";
  }
  return pawns.map((pawn) => {
    const notes = [pawn.shielded && "protégé par un Mage", pawn.movable && "jouable"].filter(Boolean);
    const name = pawnName(pawn.characterId, pawn.campId);
    return notes.length > 0 ? `${name} (${notes.join(", ")})` : name;
  }).join(", ");
}

/** Blocages d'une case, ex. ["blocage du camp bleu"]. Presque toujours un au plus. */
export const blockadeNames = (stop, pawns) =>
  blockadeCamps(stop, pawns).map((campId) => `blocage du camp ${campsById.get(campId).name}`);

/**
 * Nom complet d'un arrêt du plateau, avec son contenu actuel.
 * @param {{name: string, kind?: string, emptyName?: string}} stop
 * @param {Array<{characterId: string, campId: string, movable?: boolean}>} pawns
 * @param {string[]} [notes] ce qu'on sait de plus sur la case (traps/trapBoard.js : pièges)
 */
export function stopLabel(stop, pawns, notes = []) {
  // Écurie : l'emplacement n'a pas d'autre nom que le personnage qui l'occupe.
  if (stop.emptyName) {
    return pawns.length === 0 ? stop.emptyName : `${describeContents(pawns)}, à l'écurie`;
  }
  return [stop.name, ...notes, ...blockadeNames(stop, pawns), describeContents(pawns)].join(", ");
}

/** Côté du centre par lequel arrive un chemin de finition. */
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
    // Le numéro de la case du circuit est sa case commune (docs/api.md, « Le plateau »).
    const parts = [`Case ${squareNumber(cell.index)}`];
    if (campId) parts.push(`départ du camp ${campsById.get(campId).name}`);
    if (isSafe) parts.push("case sécurisée");
    return {
      kind: "circuit",
      place: circuitPlace(cell.index),
      row: cell.row,
      col: cell.col,
      size: 1,
      campId,
      isSafe,
      isStart: campId !== null,
      name: parts.join(", "),
    };
  });
}

/**
 * Nom d'une case du couloir, avec le dé qu'il faut pour y aller. Pour la case 1,
 * la face dépend de la distance : il faut tomber juste. La dernière est l'arrivée.
 */
function homeCellName(campId, number) {
  const need = number === 1 ? "le nombre exact" : `un ${number}`;
  const cell = number === HOME_PATH_LENGTH
    ? `case ${number}, arrivée dans la Zone de Victoire`
    : `case ${number} sur ${HOME_PATH_LENGTH}`;
  return `Couloir du camp ${campsById.get(campId).name}, ${cell}, à atteindre avec ${need}`;
}

/** Cases des chemins de finition (les couloirs), numérotées de 1 à 6. */
function homeCells(geometry) {
  return geometry.camps.flatMap((camp) => {
    const side = sideOfCenter(camp.homePath.at(-1), geometry.center);
    return camp.homePath.map((cell, step) => ({
      kind: "home",
      side,
      number: homeNumber(HOME_PATH_START + step),
      isFinish: step === HOME_PATH_LENGTH - 1,
      place: homePlace(camp.id, step),
      row: cell.row,
      col: cell.col,
      size: 1,
      campId: camp.id,
      isSafe: false,
      isStart: false,
      name: homeCellName(camp.id, homeNumber(HOME_PATH_START + step)),
    }));
  });
}

/** Bases (écuries) : un emplacement par personnage du camp. */
function bases(geometry) {
  const characterNames = CHARACTERS.map((character) => character.name).join(", ");
  return geometry.camps.map((camp) => {
    const { base } = camp;
    const slots = camp.slots.map((slot, pawn) => ({
      place: basePlace(camp.id, pawn),
      // Position sur le plateau (navigation) et dans la base (affichage).
      row: slot.row,
      col: slot.col,
      localRow: slot.row - base.row,
      localCol: slot.col - base.col,
      size: slot.size,
      campId: camp.id,
      emptyName: `Emplacement vide : ${pawnName(slot.characterId, camp.id)}`,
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
      label: `Écurie du camp ${campsById.get(camp.id).name} : ${characterNames}`,
      slots,
    };
  });
}

/**
 * Construit le modèle d'affichage du plateau.
 * @param {ReturnType<import("./boardGeometry.js").buildBoardGeometry>} geometry
 */
export function buildBoardModel(geometry) {
  const cells = [...circuitCells(geometry), ...homeCells(geometry)];
  const campBases = bases(geometry);
  return {
    size: geometry.size,
    cells,
    bases: campBases,
    // Tous les arrêts du clavier, pour retrouver un emplacement par son nom. Le
    // centre n'en est pas un : aucun personnage n'y va.
    stops: [...cells, ...campBases.flatMap((base) => base.slots)],
  };
}
