// Affichage d'une partie : anime chaque événement, le raconte (journal et
// annonces), puis met tous les panneaux d'accord avec l'état du serveur.
// C'est la « vue » de la file d'événements (game/eventPlayer.js).

import {
  ANNOUNCED_EVENTS_MAX,
  MAX_PLAYERS,
  PAWN_CAPTURE_MS,
  PAWN_STEP_MS,
  REDUCED_MOTION_QUERY,
} from "../config/constants.js";
import { progressSteps } from "../board/pawnPath.js";
import { setPageTitle } from "../ui/appHeader.js";
import { wait } from "../utils/wait.js";
import { isWithdrawn } from "./departure.js";
import {
  describeEvent, isHighlight, newHostMessage, turnAnnouncement, turnTitle, waitingAnnouncement,
} from "./gameMessages.js";
import { activePlayer, findPlayer, isMyTurn, me } from "./gameState.js";

/**
 * @param {{
 *   pawnLayer: object, dicePanel: object, turnPanel: object, playersPanel: object,
 *   journal: object, waitingPanel: object, resultBanner: object, controls: object,
 *   activeCamp: object,
 *   showMyCamp: (campId: string) => void,
 *   elements: {turn: HTMLElement, dice: HTMLElement, waiting: HTMLElement},
 *   takesFocus: boolean,
 *   onSettled: () => void,
 *   announce: (message: string) => void
 * }} parts
 */
export function createGameView(parts) {
  const { pawnLayer, dicePanel, controls, elements, announce } = parts;
  const reducedMotion = window.matchMedia(REDUCED_MOTION_QUERY);
  let shownGame = null;
  let messages = [];

  async function animateMove(event, game, signal) {
    const { camp } = findPlayer(game, event.playerId);
    for (const progress of progressSteps(event.from, event.to, event.bounced)) {
      if (signal.aborted) return;
      pawnLayer.slide(camp, event.pawn, progress, PAWN_STEP_MS);
      await wait(PAWN_STEP_MS, signal);
    }
    if (event.captured.length === 0 || signal.aborted) return;
    for (const { playerId, pawn } of event.captured) {
      const owner = findPlayer(game, playerId);
      if (owner) pawnLayer.slide(owner.camp, pawn, null, PAWN_CAPTURE_MS);
    }
    await wait(PAWN_CAPTURE_MS, signal);
  }

  /** Les panneaux selon l'étape : salle d'attente, partie, fin. */
  function showPanels(update) {
    const { game } = update;
    const isWaiting = game.status === "waiting";
    const isOver = game.status === "finished";
    const focusInWaiting = elements.waiting.contains(document.activeElement);
    const focusInDice = elements.dice.contains(document.activeElement);

    parts.showMyCamp(me(game).camp);
    parts.activeCamp.show(activePlayer(game)?.camp ?? null, isMyTurn(game));
    parts.waitingPanel.show(game);
    elements.turn.hidden = isWaiting;
    elements.dice.hidden = isWaiting;
    parts.turnPanel.show(update);
    parts.playersPanel.show(game);
    parts.resultBanner.show(game);
    dicePanel.showLastRoll(game.lastRoll, playerLabel(game, game.lastRoll?.playerId));
    dicePanel.hideButton(isOver);
    setPageTitle(isWaiting ? `Salle d'attente (${game.players.length}/${MAX_PLAYERS})` : turnTitle(game));

    // Le panneau qui avait le focus disparaît : on le donne au suivant.
    if (!isWaiting && focusInWaiting) dicePanel.focusButton();
    if (isOver && focusInDice) parts.resultBanner.focus();

    // Premier affichage en venant de l'accueil : le focus va au titre du
    // panneau principal. Après un rechargement, on ne le déplace pas.
    if (parts.takesFocus && !shownGame) (isWaiting ? parts.waitingPanel : parts.turnPanel).focus();
  }

  function playerLabel(game, playerId) {
    const player = findPlayer(game, playerId);
    return player && { name: player.name, isYou: player.id === game.you };
  }

  return {
    canAnimate: () => !document.hidden && !reducedMotion.matches,
    begin: () => controls.pause(),

    async animate(event, { game }, signal) {
      if (event.type === "rolled") await dicePanel.roll(event.face, signal);
      if (event.type === "moved" && findPlayer(game, event.playerId)) {
        await animateMove(event, game, signal);
      }
    },

    report(event, { game }) {
      const message = describeEvent(event, game);
      if (!message) return;
      parts.journal.add(message);
      if (event.type === "rematch") parts.resultBanner.setRematchMessage(message);
      if (isHighlight(event)) parts.turnPanel.showHighlight(message);
      messages.push(message);
    },

    settle(update, isLatest) {
      const { game } = update;
      pawnLayer.stopSliding();
      pawnLayer.sync(game.players.filter((player) => !isWithdrawn(player)));
      showPanels(update);
      const newHost = newHostMessage(shownGame, game);
      if (newHost) parts.journal.add(newHost);
      const spoken = [
        ...messages.slice(-ANNOUNCED_EVENTS_MAX),
        waitingAnnouncement(shownGame, game),
        turnAnnouncement(shownGame, game),
      ];
      messages = [];
      shownGame = game;
      const text = spoken.filter(Boolean).join(" ");
      if (text) announce(text);
      if (isLatest) controls.resume(game);
      parts.onSettled();
    },
  };
}
