// Disposition de l'écran de partie : bandeaux, plateau et son aide ; la colonne
// d'action (tour, dé, mes cartes, pouvoirs des héros) ; la colonne d'information
// (joueurs, journal, aides repliables) ; le bouton pour quitter ; les fenêtres.

import { Board } from "../board/board.js";
import { AttackDialog } from "../cards/attackDialog.js";
import { CardsHelp } from "../cards/cardsHelp.js";
import { HandPanel } from "../cards/handPanel.js";
import { DicePanel } from "../dice/dicePanel.js";
import { LeaveButton, LeaveDialog } from "../game/leaveControl.js";
import { NightHelp } from "../night/nightHelp.js";
import { PhaseBanner } from "../night/phaseBanner.js";
import { JournalPanel } from "../journal/journalPanel.js";
import { WaitingPanel } from "../lobby/waitingPanel.js";
import { PlayersPanel } from "../players/playersPanel.js";
import { ResultBanner } from "../players/resultBanner.js";
import { TraitsHelp } from "../players/traitsHelp.js";
import { PowerPanel } from "../powers/powerPanel.js";
import { StealDialog } from "../steal/stealDialog.js";
import { TurnPanel } from "../turn/turnPanel.js";
import { Announcer } from "./announcer.js";
import { AppHeader, Identity } from "./appHeader.js";
import { NoticeLine } from "./noticeLine.js";

const BOARD_HELP = "Au clavier : Tab pour entrer dans le plateau, flèches pour passer d'une case à "
  + "l'autre, Entrée ou Espace (ou un clic) pour jouer le personnage de la case s'il est "
  + "jouable, sinon pour entendre son contenu, Échap pour fermer une infobulle. Pendant la pose d'un "
  + "piège : Entrée sur une case encadrée pose le piège, Échap annule.";

const box = (className, children) => ({ tag: "div", props: { class: className }, children });

/**
 * Composant. L'ordre de lecture et de tabulation est celui du code : le plateau, puis
 * ce qu'on peut faire, puis ce qu'on peut lire. Sur tablette et téléphone, c'est aussi
 * l'ordre à l'écran, sauf l'aide du plateau, affichée après les panneaux. Sur grand
 * écran, la colonne d'action est à droite du plateau (layout/_app.scss).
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
    onPlaceTrap: actions.placeTrap,
    onSelectionChange: actions.select,
    onAmbiguous: actions.chooseInPanel,
    onShown: actions.boardShown,
  };
  const dice = {
    store,
    onRoll: actions.roll,
    onPlay: actions.play,
    onPreview: actions.preview,
    onGameOver: () => requestFocus("result"),
  };
  // Carte jouée ou pouvoir utilisé alors que le focus y était : il revient au dé.
  const backToDice = () => requestFocus("dice");
  const hand = {
    store,
    onPlayCard: actions.playCard,
    onPreviewCard: actions.previewCard,
    onStartTrap: actions.startTrap,
    onCancelTrap: actions.cancelTrap,
    onFocusLost: backToDice,
  };
  const powers = {
    store,
    onUsePower: actions.usePower,
    onPreviewPower: actions.previewPower,
    onOpen: actions.cancelTrap,
    onFocusLost: backToDice,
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
          // Le plateau seul dans sa boîte : sur grand écran, il y reste en place pendant
          // que la page défile, sans jamais descendre sur l'aide qui le suit.
          box("app__center", [
            box("app__board-area", [
              { tag: PhaseBanner, props: { store } },
              { tag: Board, props: board },
              { tag: NoticeLine, props: selection },
            ]),
          ]),
          { tag: "p", props: { id: "board-help", class: "app__help" }, children: [BOARD_HELP] },
          box("app__panels", [
            box("app__side app__side--actions", [
              { tag: TurnPanel, props: { store, onLow: actions.warnLowTime } },
              { tag: DicePanel, props: dice },
              { tag: HandPanel, props: hand },
              { tag: PowerPanel, props: powers },
            ]),
            box("app__side app__side--info", [
              { tag: PlayersPanel, props: { store } },
              { tag: JournalPanel, props: { store } },
              { tag: TraitsHelp },
              { tag: CardsHelp },
              { tag: NightHelp },
            ]),
          ]),
          { tag: LeaveButton, props: { store, onOpen: actions.openLeave } },
        ],
      },
      {
        tag: LeaveDialog,
        props: { store, onLeave: actions.leave, onClosed: () => requestFocus("leave") },
      },
      { tag: AttackDialog, props: { store, onClosed: backToDice } },
      { tag: StealDialog, props: { store, onChoose: actions.chooseSteal, onDone: backToDice } },
      { tag: Announcer, props: { store } },
    ],
  };
}
