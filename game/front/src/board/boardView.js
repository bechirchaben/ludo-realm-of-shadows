// Cases et écuries du plateau : composants fonctions. Ils calculent tout ce qui se
// voit (nom, infobulle, classes, place des personnages) à partir du modèle
// (boardModel.js) et de `view`, préparé par board/board.js :
//   pawns                    personnages affichés (boardState.js), avec `movable`
//   current                  case atteinte avec la touche Tab
//   targets                  cases d'arrivée montrées en aperçu (déplacement ou pouvoir)
//   activeCampId, isMyTurn   camp qui joue (null : aucun), et si c'est le mien
//   traps                    { marks, spots } : mes pièges et, pendant une pose, les cases
//                            permises (traps/trapBoard.js)
//   keepElement              retient un élément de la page sous un nom
// Aucune règle du jeu ici.
//
// Le plateau est une grille CSS : chaque élément reçoit sa place par les variables
// --row, --col et --span (lues par components/_board.scss).

import { GRID_SIZE } from "../config/constants.js";
import { trapNotes } from "../traps/trapBoard.js";
import { TRAP_SPOT_NOTE } from "../traps/trapMessages.js";
import { capitalize } from "../utils/words.js";
import { blockadeNames, pawnLabel, stopLabel } from "./boardModel.js";
import { byArrival, pawnsAt } from "./boardState.js";
import { Icon } from "./icons.js";
import { Pawn } from "./pawnView.js";

// Les lignes d'une grille CSS sont numérotées à partir de 1, les cases du
// modèle à partir de 0.
const FIRST_GRID_LINE = 1;

// Une infobulle peut dépasser de sa case : près des bords gauche et droit du
// plateau, elle s'aligne sur la case pour ne pas sortir de l'écran.
const EDGE_COLUMNS = 3;

const MY_TURN_TEXT = "À vous !";

/** Place un élément dans la grille de son parent. */
function placement(row, col, span) {
  return `--row: ${row + FIRST_GRID_LINE}; --col: ${col + FIRST_GRID_LINE}; --span: ${span}`;
}

/** Case partagée : les personnages sont rangés en carré (2 × 2, 3 × 3…). */
function pawnGrid(count) {
  const columns = Math.ceil(Math.sqrt(count));
  return `--pawn-columns: ${columns}; --pawn-lines: ${Math.ceil(count / columns)}`;
}

/** Élément masqué aux lecteurs d'écran : le nom de la case dit déjà tout. */
const decoration = (className, children = []) =>
  ({ tag: "span", props: { class: className, "aria-hidden": "true" }, children });

/**
 * Arrêt du clavier : case ou emplacement d'écurie. C'est un bouton, avec un nom
 * accessible, ses personnages, les barrières d'un blocage (components/_blockade.scss)
 * et une infobulle avec leurs noms. Un seul arrêt est dans l'ordre de tabulation, les
 * flèches mènent aux autres (« roving tabindex »).
 * `children` : ce qui est dessiné sous les personnages.
 */
function Stop({ stop, classes, position, campId, view, children }) {
  const pawns = pawnsAt(view.pawns, stop.place);
  const isShared = pawns.length > 1;
  const blockades = blockadeNames(stop, pawns).map(capitalize);
  const names = pawns.map(pawnLabel);
  const notes = trapNotes(stop.place, view.traps);
  const isTrapSpot = view.traps.spots.includes(stop.place);
  const allClasses = [
    "board__stop",
    ...classes,
    isShared && "board__stop--shared",
    pawns.some((pawn) => pawn.movable) && "board__stop--playable",
    view.targets.includes(stop.place) && "board__stop--target",
    isTrapSpot && "board__stop--trap-spot",
  ];
  return {
    tag: "button",
    props: {
      type: "button",
      class: allClasses.filter(Boolean).join(" "),
      "aria-label": stopLabel(stop, pawns, notes),
      dataPlace: stop.place,
      dataCamp: campId,
      tabindex: stop.place === view.current ? "0" : "-1",
      style: isShared ? `${position}; ${pawnGrid(pawns.length)}` : position,
      ref: view.keepElement(stop.place),
    },
    children: [
      ...children,
      blockades.length > 0 && decoration("blockade"),
      decoration("board__pawns", byArrival(pawns).map((pawn) => ({
        tag: Pawn, key: pawn.key, props: { pawn, elementRef: view.keepElement(pawn.key) },
      }))),
      // Mon piège y est écrit aussi (« Votre Fosse piégée ») ; pas la case permise, déjà encadrée.
      decoration("board__tooltip", [[...blockades, ...names, ...notes.filter((note) => note !== TRAP_SPOT_NOTE)
        .map(capitalize)].join("\n") || null]),
    ],
  };
}

const STAR = {
  tag: "span",
  props: { class: "board__star", dataIcon: "star" },
  children: [{ tag: Icon, props: { name: "star" } }],
};

/**
 * Mon piège caché sur une case : la case entière est « barrée » (contour épais et grande
 * croix), avec au centre l'image de sa carte (fosse ou pics). Il passe sous les
 * personnages, qui restent lisibles (components/_trap-mark.scss). Le nom de la case le
 * dit pour les lecteurs d'écran : le dessin est décoratif.
 */
const trapMark = (card) => ({
  tag: "span",
  props: { class: "trap-mark", "aria-hidden": "true", dataCard: card },
  children: [{ tag: "span", props: { class: "trap-mark__icon" }, children: [{ tag: Icon, props: { name: card } }] }],
});

/** Case du circuit ou d'un chemin de finition (« couloir »). */
export function Cell({ cell, view }) {
  const isHome = cell.kind === "home";
  const classes = [
    "board__cell",
    `board__cell--${cell.kind}`,
    cell.col < EDGE_COLUMNS && "board__stop--left-edge",
    cell.col >= GRID_SIZE - EDGE_COLUMNS && "board__stop--right-edge",
    cell.isSafe && "board__cell--safe",
    cell.isStart && "board__cell--start",
    cell.side && `board__cell--from-${cell.side}`,
    cell.isFinish && "board__cell--finish",
    isHome && cell.campId === view.activeCampId && "board__cell--active",
  ];
  const position = placement(cell.row, cell.col, cell.size);
  return {
    tag: Stop,
    props: { stop: cell, classes, position, campId: cell.campId, view },
    children: [
      // Arrivée : sa forme, case et pointe vers le centre, est dessinée en dessous.
      cell.isFinish && decoration("board__goal"),
      // Couloir : de 2 à 6, le dé qui mène à la case.
      isHome && decoration("board__number", [String(cell.number)]),
      cell.isSafe && STAR,
      view.traps.marks.has(cell.place) && trapMark(view.traps.marks.get(cell.place)),
    ],
  };
}

/**
 * Écurie d'un camp : un groupe nommé, un emplacement par personnage. Quand c'est à
 * ce camp de jouer, elle s'allume et son nom change : un indice de plus que la
 * couleur. Les lecteurs d'écran ont déjà le nom du groupe et l'annonce du tour.
 */
export function Base({ base, view }) {
  const { yard } = base;
  const isActive = base.campId === view.activeCampId;
  const activeName = view.isMyTurn ? MY_TURN_TEXT : `${base.campLabel} joue`;
  return {
    tag: "div",
    props: {
      class: isActive ? "camp-base camp-base--active" : "camp-base",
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
          style: placement(yard.row, yard.col, yard.size),
        },
      },
      decoration("camp-base__name", [isActive ? activeName : base.campLabel]),
      ...base.slots.map((slot) => ({
        tag: Stop,
        props: {
          stop: slot,
          classes: ["camp-base__slot"],
          position: placement(slot.localRow, slot.localCol, slot.size),
          view,
        },
      })),
    ],
  };
}
