// Disposition de l'écran de partie : bandeaux, plateau, aide, panneaux du tour et
// du dé, joueurs, aide sur les traits, journal, puis le bouton pour quitter et sa fenêtre.

import { Board } from "../board/board.js";
import { DicePanel } from "../dice/dicePanel.js";
import { LeaveButton, LeaveDialog } from "../game/leaveControl.js";
import { JournalPanel } from "../journal/journalPanel.js";
import { WaitingPanel } from "../lobby/waitingPanel.js";
import { PlayersPanel } from "../players/playersPanel.js";
import { ResultBanner } from "../players/resultBanner.js";
import { TraitsHelp } from "../players/traitsHelp.js";
import { TurnPanel } from "../turn/turnPanel.js";
import { Announcer } from "./announcer.js";
import { AppHeader, Identity } from "./appHeader.js";
import { NoticeLine } from "./noticeLine.js";

const BOARD_HELP = "Au clavier : Tab pour entrer dans le plateau, flèches pour passer d'une case à "
  + "l'autre, Entrée ou Espace (ou un clic) pour jouer le personnage de la case s'il est "
  + "jouable, sinon pour entendre son contenu, Échap pour fermer une infobulle.";

const box = (className, children) => ({ tag: "div", props: { class: className }, children });

/**
 * Composant. L'ordre de lecture et de tabulation est celui du code. Sur mobile,
 * c'est aussi l'ordre à l'écran, sauf l'aide, affichée après les panneaux.
 * @param {{
 *   store: object,
 *   campId: string|null,
 *   actions: object
 * }} props campId : camp du joueur ; data-camp colore l'en-tête (layout/_app.scss)
 *   et le fond de la page (base/_page.scss) ; actions : voir gameScreen.js
 */
export function GameLayout({ store, campId, actions }) {
  const { announce, requestFocus } = actions;
  const status = { store, field: "status", id: "connection-status", class: "status" };
  const selection = { store, field: "selection", id: "board-selection", class: "app__selection" };
  const waiting = {
    store, announce, onStart: actions.start, onGameStarted: () => requestFocus("dice"),
  };
  const result = {
    store, announce, askRematch: actions.askRematch, onRematch: actions.onRematch,
  };
  const board = {
    store,
    onPlay: actions.play,
    onPreview: actions.preview,
    onInspect: actions.inspect,
    onSelectionChange: actions.select,
    onAmbiguous: actions.chooseInPanel,
    onShown: actions.boardShown,
  };
  const dice = {
    store,
    onRoll: actions.roll,
    onPlay: actions.play,
    onPreview: actions.preview,
    onUsePower: actions.usePower,
    onPreviewPower: actions.previewPower,
    onGameOver: () => requestFocus("result"),
  };
  return {
    tag: "div",
    props: { class: "app app--game", dataCamp: campId },
    children: [
      { tag: AppHeader, children: [{ tag: Identity, props: { campId } }] },
      {
        tag: "main",
        props: { class: "app__main" },
        children: [
          box("app__top", [
            { tag: NoticeLine, props: status },
            { tag: WaitingPanel, props: waiting },
            { tag: ResultBanner, props: result },
          ]),
          box("app__center", [
            box("app__board-area", [{ tag: Board, props: board }, { tag: NoticeLine, props: selection }]),
            { tag: "p", props: { id: "board-help", class: "app__help" }, children: [BOARD_HELP] },
          ]),
          box("app__panels", [
            box("app__side app__side--turn", [
              { tag: TurnPanel, props: { store, onLow: actions.warnLowTime } },
              { tag: DicePanel, props: dice },
            ]),
            box("app__side app__side--players", [
              { tag: PlayersPanel, props: { store } },
              { tag: TraitsHelp },
              { tag: JournalPanel, props: { store } },
            ]),
          ]),
          { tag: LeaveButton, props: { store, onOpen: actions.openLeave } },
        ],
      },
      {
        tag: LeaveDialog,
        props: { store, onLeave: actions.leave, onClosed: () => requestFocus("leave") },
      },
      { tag: Announcer, props: { store } },
    ],
  };
}
