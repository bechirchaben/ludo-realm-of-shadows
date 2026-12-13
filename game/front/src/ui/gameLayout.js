// Structure de l'écran de partie pour le moteur generateStructure du framework
// JS : bandeaux, plateau, panneaux du tour et du dé, joueurs, journal, aide.

import { headerStructure, identityStructure } from "./appHeader.js";

// Identifiants des éléments que les modules retrouvent après le rendu.
export const IDS = Object.freeze({
  board: "board",
  boardHelp: "board-help",
  boardSelection: "board-selection",
  status: "connection-status",
  waiting: "waiting-room",
  waitingTitle: "waiting-title",
  result: "result",
  resultTitle: "result-title",
  turn: "turn",
  turnTitle: "turn-title",
  dice: "dice-panel",
  diceTitle: "dice-title",
  players: "players",
  playersTitle: "players-title",
  journal: "journal",
  journalTitle: "journal-title",
  announcer: "announcer",
});

/** Texte de la zone « Case sélectionnée » (label : nom de l'arrêt activé). */
export function selectionText(label) {
  return `Case sélectionnée : ${label}`;
}

/**
 * L'ordre de lecture et de tabulation : bandeaux, plateau, tour et dé, joueurs
 * et journal. Sur mobile, c'est aussi l'ordre à l'écran.
 * @param {{board: object, waiting: object, result: object, turn: object,
 *   dice: object, players: object, journal: object}} parts structures des panneaux
 * @returns {object} structure {tag, props, children}
 */
export function gameStructure({ board, waiting, result, turn, dice, players, journal }) {
  return {
    tag: "div",
    props: { class: "app" },
    children: [
      headerStructure([identityStructure()]),
      {
        tag: "main",
        props: { class: "app__main" },
        children: [
          {
            tag: "div",
            props: { class: "app__top" },
            children: [
              // Chargement ou connexion perdue. Pas de région aria-live :
              // l'annonceur lit déjà ces messages.
              { tag: "p", props: { id: IDS.status, class: "status" }, children: ["Chargement de la partie…"] },
              waiting,
              result,
            ],
          },
          {
            tag: "div",
            props: { class: "app__board-area" },
            children: [
              board,
              {
                tag: "p",
                props: { id: IDS.boardSelection, class: "app__selection", hidden: "" },
              },
            ],
          },
          { tag: "div", props: { class: "app__side app__side--turn" }, children: [turn, dice] },
          { tag: "div", props: { class: "app__side app__side--players" }, children: [players, journal] },
          {
            tag: "p",
            props: { id: IDS.boardHelp, class: "app__help" },
            children: [
              "Au clavier : Tab pour entrer dans le plateau, flèches pour passer d'une case à "
                + "l'autre, Entrée ou Espace (ou un clic) pour jouer le personnage de la case s'il est "
                + "jouable, sinon pour entendre son contenu, Échap pour fermer une infobulle.",
            ],
          },
        ],
      },
      // Région d'annonces : présente dès le départ (une région ajoutée en même
      // temps que son message n'est pas toujours lue).
      {
        tag: "p",
        props: { id: IDS.announcer, class: "visually-hidden", "aria-live": "polite", "aria-atomic": "true" },
      },
    ],
  };
}
