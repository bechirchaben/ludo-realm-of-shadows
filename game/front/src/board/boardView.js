// Vue du plateau : transforme le modèle (boardModel.js) en structure pour le
// moteur generateStructure du framework JS. Aucune règle du jeu ici.
//
// Le plateau est une grille CSS : chaque élément reçoit sa place par les
// variables --row, --col et --span (lues par components/_board.scss).
// Chaque case, emplacement de base et la Zone de Victoire est un « arrêt »
// de la navigation au clavier : un bouton avec un nom accessible et sa
// position sur la grille (data-row, data-col, data-span). Les personnages sont
// posés ensuite dans leur emplacement (data-place) par board/pawnLayer.js.

import { stopLabel } from "./boardModel.js";

// Les lignes d'une grille CSS sont numérotées à partir de 1, les cases du
// modèle à partir de 0.
const FIRST_GRID_LINE = 1;

// Une infobulle peut dépasser de sa case : près des bords gauche et droit du
// plateau, elle s'aligne sur la case pour ne pas sortir de l'écran.
const EDGE_COLUMNS = 2;

/** Place un élément dans la grille de son parent. */
function placement(row, col, span) {
  return `--row: ${row + FIRST_GRID_LINE}; --col: ${col + FIRST_GRID_LINE}; --span: ${span}`;
}

/**
 * Propriétés communes à tous les arrêts du clavier. Ils sont tous hors de
 * l'ordre de tabulation (tabindex -1) : la navigation au clavier en remet un
 * seul à 0 (« roving tabindex »).
 */
function stopProps(stop, className) {
  const { row, col, size, place } = stop;
  return {
    type: "button",
    class: `board__stop ${className}`,
    "aria-label": stopLabel(stop, []),
    dataPlace: place,
    tabindex: "-1",
    dataRow: String(row),
    dataCol: String(col),
    dataSpan: String(size),
  };
}

/**
 * Contenu commun d'un arrêt : la place des personnages et une infobulle avec
 * leurs noms. Décoratif : le nom accessible est celui du bouton.
 */
function contentsStructure() {
  return [
    { tag: "span", props: { class: "board__pawns", "aria-hidden": "true" } },
    { tag: "span", props: { class: "board__tooltip", "aria-hidden": "true" } },
  ];
}

/**
 * Numéro d'une case du couloir : de 2 à 6, le dé qui y mène. Décoratif pour les lecteurs d'écran : le
 * nom de la case le dit déjà.
 */
function numberStructure(number) {
  return { tag: "span", props: { class: "board__number", "aria-hidden": "true" }, children: [String(number)] };
}

/** Case du circuit ou d'un chemin de finition. */
function cellStructure(cell, boardSize) {
  const classes = ["board__cell", `board__cell--${cell.kind}`];
  if (cell.col < EDGE_COLUMNS) classes.push("board__stop--left-edge");
  if (cell.col >= boardSize - EDGE_COLUMNS) classes.push("board__stop--right-edge");
  if (cell.isSafe) classes.push("board__cell--safe");
  if (cell.isStart) classes.push("board__cell--start");

  const props = {
    ...stopProps(cell, classes.join(" ")),
    style: placement(cell.row, cell.col, cell.size),
  };
  if (cell.campId) {
    props.dataCamp = cell.campId;
  }
  const children = contentsStructure();
  if (cell.isSafe) children.unshift({ tag: "span", props: { class: "board__star", dataIcon: "star" } });
  if (cell.kind === "home") children.unshift(numberStructure(cell.number));
  return { tag: "button", props, children };
}

/** Base (écurie) d'un camp : un groupe nommé, un emplacement par personnage. */
function baseStructure(base) {
  return {
    tag: "div",
    props: {
      class: "camp-base",
      role: "group",
      "aria-label": base.label,
      dataCamp: base.campId,
      style: `${placement(base.row, base.col, base.size)}; --base-size: ${base.size}`,
    },
    children: [
      {
        tag: "span",
        props: {
          class: "camp-base__yard",
          "aria-hidden": "true",
          style: placement(base.yard.row, base.yard.col, base.yard.size),
        },
      },
      // Nom visible du camp : un indice de plus que la couleur. Masqué aux
      // lecteurs d'écran, qui ont déjà le nom du groupe.
      { tag: "span", props: { class: "camp-base__name", "aria-hidden": "true" }, children: [base.campLabel] },
      ...base.slots.map((slot) => ({
        tag: "button",
        props: {
          ...stopProps(slot, "camp-base__slot"),
          style: placement(slot.localRow, slot.localCol, slot.size),
        },
        children: contentsStructure(),
      })),
    ],
  };
}

/**
 * Zone de Victoire : un triangle par camp, du côté de son chemin de finition,
 * où se rangent ses personnages arrivés.
 */
function centerStructure(center) {
  return {
    tag: "button",
    props: {
      ...stopProps(center, "board__center"),
      style: placement(center.row, center.col, center.size),
    },
    children: [
      ...center.triangles.map((triangle) => ({
        tag: "span",
        props: {
          class: `board__triangle board__triangle--${triangle.side}`,
          dataCamp: triangle.campId,
          "aria-hidden": "true",
        },
        children: [numberStructure(triangle.number)],
      })),
      ...center.triangles.map((triangle) => ({
        tag: "span",
        props: {
          class: `board__pawns board__finish board__finish--${triangle.side}`,
          dataFinish: triangle.campId,
          "aria-hidden": "true",
        },
      })),
      { tag: "span", props: { class: "board__tooltip", "aria-hidden": "true" } },
    ],
  };
}

/**
 * Structure complète du plateau.
 * @param {ReturnType<import("./boardModel.js").buildBoardModel>} model
 * @param {{id: string, describedBy: string}} options identifiants à relier
 */
export function boardStructure(model, { id, describedBy }) {
  return {
    tag: "div",
    props: {
      id,
      class: "board",
      role: "group",
      "aria-label": "Plateau de jeu",
      "aria-describedby": describedBy,
      style: `--grid-size: ${model.size}`,
    },
    children: [
      ...model.cells.map((cell) => cellStructure(cell, model.size)),
      ...model.bases.map(baseStructure),
      centerStructure(model.center),
    ],
  };
}
