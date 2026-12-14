// Écran de partie : construit la page, puis branche ensemble la
// synchronisation, la file d'événements, l'affichage et les commandes.
// Retourne une fonction de démontage qui libère tout (écouteurs, minuteries,
// demandes au serveur).

import generateStructure from "../../../../framework-js/src/core/generateStructure.js";
import { fetchState, leaveGame, rematchGame, sendAction, startGame } from "../api/apiClient.js";
import { createActiveCamp } from "../board/activeCamp.js";
import { buildBoardGeometry } from "../board/boardGeometry.js";
import { buildBoardModel } from "../board/boardModel.js";
import { setupBoardPlay } from "../board/boardPlay.js";
import { boardStructure } from "../board/boardView.js";
import { mountIcons } from "../board/icons.js";
import { createPawnLayer } from "../board/pawnLayer.js";
import { setupTooltipDismissal } from "../board/tooltips.js";
import { dicePanelStructure, setupDicePanel } from "../dice/dicePanel.js";
import { createEventPlayer } from "../game/eventPlayer.js";
import { createGameSync } from "../game/gameSync.js";
import { createGameView } from "../game/gameView.js";
import { leaveButtonStructure, leaveDialogStructure, setupLeaveControl } from "../game/leaveControl.js";
import { createTurnControls } from "../game/turnControls.js";
import { journalPanelStructure, setupJournalPanel } from "../journal/journalPanel.js";
import { setupWaitingPanel, waitingPanelStructure } from "../lobby/waitingPanel.js";
import { playersPanelStructure, setupPlayersPanel } from "../players/playersPanel.js";
import { resultBannerStructure, setupResultBanner } from "../players/resultBanner.js";
import { setupTurnPanel, turnPanelStructure } from "../turn/turnPanel.js";
import { createAnnouncer } from "./announcer.js";
import { setPageTitle, showIdentity } from "./appHeader.js";
import { gameStructure, IDS, selectionText } from "./gameLayout.js";

const LOST_CONNECTION = "Connexion perdue. Nouvelle tentative en cours…";

function buildPage(model) {
  const app = generateStructure(gameStructure({
    board: boardStructure(model, { id: IDS.board, describedBy: IDS.boardHelp }),
    waiting: waitingPanelStructure({ id: IDS.waiting, titleId: IDS.waitingTitle }),
    result: resultBannerStructure({ id: IDS.result, titleId: IDS.resultTitle }),
    turn: turnPanelStructure({ id: IDS.turn, titleId: IDS.turnTitle }),
    dice: dicePanelStructure({ id: IDS.dice, titleId: IDS.diceTitle }),
    players: playersPanelStructure({ id: IDS.players, titleId: IDS.playersTitle }),
    journal: journalPanelStructure({ id: IDS.journal, titleId: IDS.journalTitle }),
    leave: leaveButtonStructure({ id: IDS.leave }),
    leaveDialog: leaveDialogStructure({ id: IDS.leaveDialog }),
  }));
  mountIcons(app);
  return app;
}

/**
 * @param {HTMLElement} root conteneur de l'application
 * @param {{
 *   session: {gameId: number, playerId: number, token: string},
 *   first: {game: object, events: object[]}|null,
 *   onRematch: (entry: object) => void,
 *   onLeft: () => void,
 *   onSessionLost: () => void
 * }} options first : état reçu en créant ou en rejoignant la partie ; null
 *   après un rechargement de la page ; onRematch : entrée dans une nouvelle
 *   partie ; onLeft : le joueur a quitté la partie
 * @returns {() => void} démontage de l'écran
 */
export function mountGameScreen(root, { session, first, onRematch, onLeft, onSessionLost }) {
  const model = buildBoardModel(buildBoardGeometry());
  const app = buildPage(model);
  root.replaceChildren(app);
  setPageTitle("Partie");

  const element = (id) => app.querySelector(`#${id}`);
  const board = element(IDS.board);
  const status = element(IDS.status);
  const selection = element(IDS.boardSelection);
  const { announce, dispose: disposeAnnouncer } = createAnnouncer(element(IDS.announcer));

  let inspectedStop = null;

  const pawnLayer = createPawnLayer(board, model.stops);
  const turnPanel = setupTurnPanel(element(IDS.turn), {
    onLow: (seconds, isMine) => isMine && announce(`Plus que ${seconds} secondes.`),
  });
  const dicePanel = setupDicePanel(element(IDS.dice), {
    onRoll: () => controls.roll(),
    onPlay: (pawn) => controls.play(pawn),
    onPreview: (pawn) => controls.preview(pawn),
  });
  const waitingPanel = setupWaitingPanel(element(IDS.waiting), {
    onStart: () => sync.launch(), announce,
  });
  const resultBanner = setupResultBanner(element(IDS.result), {
    askRematch: () => sync.rematch(), onRematch, announce,
  });
  const leaveControl = setupLeaveControl(
    { button: element(IDS.leave), dialog: element(IDS.leaveDialog) },
    { onLeave: () => sync.leave() }
  );

  const controls = createTurnControls({
    send: (action) => sync.send(action), dicePanel, pawnLayer, announce,
  });
  const eventPlayer = createEventPlayer(createGameView({
    pawnLayer, dicePanel, turnPanel, waitingPanel, resultBanner, controls, announce,
    playersPanel: setupPlayersPanel(element(IDS.players)),
    journal: setupJournalPanel(element(IDS.journal)),
    activeCamp: createActiveCamp(board),
    showMyCamp: (campId) => showIdentity(app, campId),
    elements: { turn: element(IDS.turn), dice: element(IDS.dice), waiting: element(IDS.waiting) },
    takesFocus: first !== null,
    onSettled: showSelection,
  }));

  /** Récrit « Case sélectionnée » : le nom de la case suit son contenu. */
  function showSelection() {
    selection.hidden = !inspectedStop;
    if (inspectedStop) selection.textContent = selectionText(inspectedStop.getAttribute("aria-label"));
  }

  function showStatus(message) {
    status.textContent = message ?? "";
    status.hidden = !message;
  }

  const sync = createGameSync({
    fetchState: (since, signal) => fetchState(session, since, signal),
    sendAction: (action, signal) => sendAction(session, action, signal),
    startGame: (signal) => startGame(session, signal),
    leaveGame: (signal) => leaveGame(session, signal),
    rematchGame: (signal) => rematchGame(session, signal),
    onUpdate(update) {
      showStatus(null);
      eventPlayer.push(update);
      leaveControl.show(update.game);
    },
    onConnectionChange(connected) {
      showStatus(connected ? null : LOST_CONNECTION);
      announce(connected ? "Connexion rétablie." : LOST_CONNECTION);
      if (!connected) return;
      [controls, waitingPanel, resultBanner, leaveControl].forEach((part) => part.connectionRestored());
    },
    onSessionLost,
    onLeft,
  });

  /** Case non jouable : son contenu est affiché sous le plateau et annoncé. */
  function inspect(stop) {
    inspectedStop = stop;
    showSelection();
    announce(stop.getAttribute("aria-label"));
  }

  const removeBoardPlay = setupBoardPlay(board, pawnLayer, {
    onPlay: controls.play,
    onPreview: controls.preview,
    onInspect: inspect,
    onAmbiguous(pawns) {
      announce("Plusieurs personnages jouables sur cette case : choisissez dans la liste.");
      dicePanel.focusChoice(pawns[0]);
    },
  });
  const removeTooltips = setupTooltipDismissal(board);

  // Onglet caché : on termine l'animation en cours. De retour : état complet,
  // pour un minuteur exact même après une mise en veille.
  function handleVisibility() {
    if (document.hidden) eventPlayer.skip();
    else sync.refresh({ full: true });
  }
  const handleOnline = () => sync.refresh();
  document.addEventListener("visibilitychange", handleVisibility);
  window.addEventListener("online", handleOnline);

  sync.start(first);

  return function unmount() {
    document.removeEventListener("visibilitychange", handleVisibility);
    window.removeEventListener("online", handleOnline);
    sync.stop();
    eventPlayer.dispose();
    controls.dispose();
    [turnPanel, dicePanel, waitingPanel, resultBanner, leaveControl].forEach((part) => part.dispose());
    removeBoardPlay();
    removeTooltips();
    disposeAnnouncer();
    app.remove();
  };
}
