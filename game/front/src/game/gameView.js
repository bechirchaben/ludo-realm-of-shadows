// Déroulé d'une partie à l'écran : anime chaque événement, le raconte (journal et
// annonces), puis écrit l'état du serveur dans le store (game/gameStore.js). Les
// composants font le reste. C'est la « vue » de la file d'événements
// (game/eventPlayer.js). Aucun accès à la page : vérifié par gameView.check.js.

import {
  ANNOUNCED_EVENTS_MAX,
  DICE_ROLL_ANIMATION_MS,
  JOURNAL_LENGTH,
  MAX_PLAYERS,
  NO_FACE,
  PAWN_CAPTURE_MS,
  PAWN_POWER_MS,
  PAWN_STEP_MS,
} from "../config/constants.js";
import { progressSteps } from "../board/pawnPath.js";
import { wait } from "../utils/wait.js";
import {
  describeEvent, isHighlight, newHostMessage, turnAnnouncement, turnTitle, waitingAnnouncement,
} from "./gameMessages.js";
import { findPlayer } from "./gameState.js";

/**
 * @param {{
 *   store: object,
 *   controls: {pause: () => void, resume: (game: object) => void},
 *   announce: (message: string) => void,
 *   setTitle: (title: string) => void,
 *   canAnimate: () => boolean,
 *   takesFocus: boolean,
 *   news?: {report: Function, settle: Function, readTrap: Function}
 * }} options controls : game/turnControls.js ; setTitle : titre de l'onglet ;
 *   news : nouvelles des cartes (cards/cardNews.js : pioches, attaques reçues, piège
 *   tombé sur moi) ;
 *   takesFocus : on vient de l'accueil, le focus est à replacer. Après un
 *   rechargement, on ne le déplace pas.
 */
const NO_NEWS = Object.freeze({ report() {}, settle() {}, readTrap: async () => {} });

export function createGameView({ store, controls, announce, setTitle, canAnimate, takesFocus, news = NO_NEWS }) {
  let shownGame = null;
  let messages = [];
  let lineCount = 0;

  function addToJournal(text) {
    lineCount += 1;
    const line = { id: lineCount, text };
    store.setState(({ journal }) => ({ journal: [line, ...journal].slice(0, JOURNAL_LENGTH) }));
  }

  /** Le dé roule, puis montre la face donnée par le serveur. */
  async function animateRoll(face, signal) {
    store.setState(({ dice }) => ({ dice: { ...dice, isRolling: true } }));
    await wait(DICE_ROLL_ANIMATION_MS, signal);
    store.setState({ dice: { face, isRolling: false } });
  }

  /** Glissement de plusieurs personnages en même temps ; un joueur inconnu est ignoré. */
  async function slideAll(moves, game, ms, signal) {
    const slides = moves
      .map(({ playerId, pawn, progress }) => ({ owner: findPlayer(game, playerId), pawn, progress }))
      .filter(({ owner }) => owner)
      .map(({ owner, pawn, progress }) => ({ campId: owner.camp, pawn, progress, ms }));
    if (slides.length === 0 || signal.aborted) return;
    store.setState({ slides });
    await wait(ms, signal);
  }

  /** Les personnages capturés retournent à l'écurie. */
  const animateCaptures = (captured, game, signal) =>
    slideAll(captured.map((ref) => ({ ...ref, progress: null })), game, PAWN_CAPTURE_MS, signal);

  async function animateMove(event, game, signal) {
    const { camp } = findPlayer(game, event.playerId);
    for (const progress of progressSteps(event.from, event.to, event.bounced)) {
      if (signal.aborted) return;
      store.setState({ slides: [{ campId: camp, pawn: event.pawn, progress, ms: PAWN_STEP_MS }] });
      await wait(PAWN_STEP_MS, signal);
    }
    await animateCaptures(event.captured, game, signal);
  }

  /**
   * Pouvoir : la cible glisse d'un seul geste (repoussée ou échangée) ; pour un
   * échange, le Mage glisse en même temps à sa place. Puis les captures.
   */
  async function animatePower(event, game, signal) {
    if (event.power === "steal") return; // Vol à la tire : personne ne bouge.
    const moves = [{ ...event.target, progress: event.targetTo }];
    if (event.power === "swap") moves.push({ playerId: event.playerId, pawn: event.pawn, progress: event.to });
    await slideAll(moves, game, PAWN_POWER_MS, signal);
    await animateCaptures(event.captured, game, signal);
  }

  /** Poussée de force : comme un Coup de bouclier, la cible glisse, puis les captures. */
  async function animateCard(event, game, signal) {
    if (event.card !== "forcePush") return;
    await slideAll([{ ...event.target, progress: event.targetTo }], game, PAWN_POWER_MS, signal);
    await animateCaptures(event.captured, game, signal);
  }

  /**
   * Piège déclenché : sur moi, la fenêtre « Vous avez été touché ! » s'ouvre d'abord et
   * on attend « J'ai compris » (le héros reste sur la case du piège). Puis, pour une Case
   * à pics, le héros recule d'un seul geste, comme repoussé.
   */
  async function animateTrap(event, game, signal) {
    if (!findPlayer(game, event.playerId)) return;
    await news.readTrap(event, game, signal);
    if (event.to === event.from) return;
    await slideAll([{ playerId: event.playerId, pawn: event.pawn, progress: event.to }], game, PAWN_POWER_MS, signal);
  }

  return {
    canAnimate,
    begin: () => controls.pause(),

    async animate(event, { game }, signal) {
      if (event.type === "rolled") await animateRoll(event.face, signal);
      if (event.type === "moved" && findPlayer(game, event.playerId)) {
        await animateMove(event, game, signal);
      }
      if (event.type === "powerUsed") await animatePower(event, game, signal);
      if (event.type === "cardPlayed") await animateCard(event, game, signal);
      if (event.type === "trapTriggered") await animateTrap(event, game, signal);
    },

    report(event, { game }) {
      news.report(event, game);
      const message = describeEvent(event, game);
      if (!message) return;
      addToJournal(message);
      if (event.type === "rematch") store.setState({ rematchNews: message });
      // Le fait marquant reste affiché aux tours suivants : sans la relance, déjà passée.
      if (isHighlight(event)) {
        store.setState({ highlight: describeEvent({ ...event, extraRoll: false }, game) });
      }
      messages.push(message);
    },

    settle({ game, receivedAt }, isLatest) {
      const isWaiting = game.status === "waiting";
      const dice = { face: game.lastRoll?.face ?? NO_FACE, isRolling: false };
      store.setState({ game, receivedAt, dice });
      setTitle(isWaiting ? `Salle d'attente (${game.players.length}/${MAX_PLAYERS})` : turnTitle(game));
      // Premier affichage : le focus va au titre du panneau principal.
      if (takesFocus && !shownGame) store.setState({ focus: { on: isWaiting ? "waiting" : "turn" } });

      const newHost = newHostMessage(shownGame, game);
      if (newHost) addToJournal(newHost);
      const spoken = [
        ...messages.slice(-ANNOUNCED_EVENTS_MAX),
        waitingAnnouncement(shownGame, game),
        turnAnnouncement(shownGame, game),
      ];
      messages = [];
      shownGame = game;
      const text = spoken.filter(Boolean).join(" ");
      if (text) announce(text);
      if (!isLatest) return;
      controls.resume(game);
      news.settle(game);
    },
  };
}
