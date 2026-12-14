// Synchronisation avec le serveur : interroge l'état à intervalle régulier,
// envoie les actions, ignore les réponses en retard et reprend seule après une
// coupure. Aucun accès à la page : tout passe par les fonctions reçues.

import { FINISHED_POLL_INTERVAL_MS, POLL_INTERVAL_MS, RETRY_MAX_INTERVAL_MS } from "../config/constants.js";
import { ApiError } from "../api/apiErrors.js";

/** Délai avant la prochaine demande, allongé après chaque échec de suite. */
export function nextDelay(failures) {
  return Math.min(POLL_INTERVAL_MS * 2 ** failures, RETRY_MAX_INTERVAL_MS);
}

/**
 * @param {{
 *   fetchState: (since: number|null, signal: AbortSignal) => Promise<object>,
 *   sendAction: (action: object, signal: AbortSignal) => Promise<object>,
 *   startGame: (signal: AbortSignal) => Promise<void>,
 *   leaveGame: (signal: AbortSignal) => Promise<void>,
 *   rematchGame: (signal: AbortSignal) => Promise<object>,
 *   onUpdate: (update: {game: object, events: object[], receivedAt: number}) => void,
 *   onConnectionChange: (connected: boolean) => void,
 *   onSessionLost: () => void,
 *   onLeft: () => void,
 *   now?: () => number
 * }} options receivedAt : moment de la réponse, selon performance.now() ;
 *   onLeft : le joueur a quitté la partie à sa demande
 */
export function createGameSync({
  fetchState, sendAction, startGame, leaveGame, rematchGame,
  onUpdate, onConnectionChange, onSessionLost, onLeft,
  now = () => performance.now(),
}) {
  const controller = new AbortController();
  let version = null;
  let polling = false;
  let pollAgain = false;
  let wantsFullState = false;
  let sending = false;
  let finished = false;
  let leaving = false;
  // Relance en cours d'envoi : promesse de l'entrée obtenue, ou de null.
  let rematching = null;
  // Vrai dès que le joueur a demandé à partir, même si la réponse s'est perdue.
  let leaveAsked = false;
  let failures = 0;
  let timer = null;

  const stopped = () => controller.signal.aborted;

  /** Garde une réponse si elle est plus récente que ce qui est connu. */
  function accept({ game, events }) {
    if (version !== null && game.version < version) return;
    const known = version;
    version = game.version;
    finished = game.status === "finished";
    onUpdate({
      game,
      // Une même étape peut arriver deux fois (action puis interrogation) :
      // on ne garde que les événements pas encore vus.
      events: known === null ? events : events.filter((event) => event.version > known),
      receivedAt: now(),
    });
  }

  function stop() {
    controller.abort();
    clearTimeout(timer);
  }

  /**
   * Jeton refusé : tout s'arrête. Si le joueur a demandé à partir, c'est que le
   * serveur l'a fait, même quand une autre demande l'apprend la première.
   * @returns {boolean} vrai si la session est perdue
   */
  function handleSessionLoss(error) {
    if (!(error instanceof ApiError) || !error.isSessionLost) return false;
    stop();
    if (leaveAsked) onLeft();
    else onSessionLost();
    return true;
  }

  function setFailures(count) {
    const wasConnected = failures === 0;
    failures = count;
    if (wasConnected !== (count === 0)) onConnectionChange(count === 0);
  }

  // Une seule demande d'état à la fois : un besoin pressant pendant une
  // demande en cours est noté et servi juste après.
  async function poll() {
    if (stopped()) return;
    if (polling) {
      pollAgain = true;
      return;
    }
    clearTimeout(timer);
    polling = true;
    const since = wantsFullState ? null : version;
    wantsFullState = false;
    try {
      const state = await fetchState(since, controller.signal);
      if (stopped()) return;
      setFailures(0);
      if (state.changed) {
        // Version plus petite que celle demandée : ce n'est pas une réponse en
        // retard, le serveur est vraiment revenu en arrière. On repart de lui.
        if (since !== null && version === since && state.game.version < since) version = null;
        accept(state);
      }
    } catch (error) {
      if (stopped() || handleSessionLoss(error)) return;
      // Version refusée ou demande complète perdue : redemander tout l'état.
      if (since === null || (error instanceof ApiError && error.status === 422)) wantsFullState = true;
      setFailures(failures + 1);
    } finally {
      polling = false;
    }
    if (stopped()) return;
    const delay = pollAgain ? 0 : Math.max(nextDelay(failures), finished ? FINISHED_POLL_INTERVAL_MS : 0);
    pollAgain = false;
    timer = setTimeout(poll, delay);
  }

  /** Interroge tout de suite ; `full` redemande l'état entier (minuteur exact). */
  function refresh({ full = false } = {}) {
    if (full) wantsFullState = true;
    poll();
  }

  /**
   * Fait un envoi au serveur. Un second envoi pendant le premier est ignoré.
   * @param {(signal: AbortSignal) => Promise<object|void>} request rend le nouvel
   *   état, ou rien si la réponse n'en contient pas
   * @returns {Promise<boolean>} vrai si le serveur l'a accepté
   * @throws {Error} refus ou échec, après avoir demandé une mise à jour
   */
  async function submit(request) {
    if (sending || stopped()) return false;
    sending = true;
    try {
      const state = await request(controller.signal);
      if (stopped()) return false;
      if (!state) refresh();
      else if (state.changed) accept(state);
      return true;
    } catch (error) {
      if (stopped() || handleSessionLoss(error)) return false;
      refresh();
      throw error;
    } finally {
      sending = false;
    }
  }

  /** Envoie une action de jeu (mêmes retours et erreurs que `submit`). */
  const send = (action) => submit((signal) => sendAction(action, signal));

  /** Demande à lancer la partie (mêmes retours et erreurs que `submit`). */
  const launch = () => submit(startGame);

  /**
   * Demande à relancer une partie finie (mêmes erreurs que `submit`).
   * @returns {Promise<object|null>} entrée dans la nouvelle partie, ou null si rien
   *   n'est à faire (demande déjà en cours, écran quitté)
   */
  async function rematch() {
    let entry = null;
    const asked = submit(async (signal) => {
      entry = await rematchGame(signal);
    }).then((accepted) => (accepted ? entry : null));
    // Un second clic ne remplace pas la demande en cours.
    if (!rematching) {
      rematching = asked.catch(() => null);
      rematching.then(() => { rematching = null; });
    }
    return asked;
  }

  /**
   * Quitte la partie, même si un autre envoi est en cours. Accepté, ou déjà fait :
   * tout s'arrête et `onLeft` est appelé une seule fois. Une relance en cours passe
   * d'abord : si elle réussit, le joueur entre dans la nouvelle partie et pourra la
   * quitter. Sinon, il y resterait inscrit sans le savoir.
   * @throws {Error} échec, après avoir demandé une mise à jour : on peut réessayer
   */
  async function leave() {
    if (leaving || stopped()) return;
    leaving = true;
    if (rematching && (await rematching || stopped())) {
      leaving = false;
      return;
    }
    leaveAsked = true;
    try {
      await leaveGame(controller.signal);
    } catch (error) {
      if (stopped() || handleSessionLoss(error)) return;
      refresh();
      throw error;
    } finally {
      leaving = false;
    }
    if (stopped()) return;
    stop();
    onLeft();
  }

  /** @param {{game: object, events: object[]}|null} first état déjà reçu, s'il y en a un */
  function start(first) {
    if (first) accept(first);
    poll();
  }

  return { start, stop, send, launch, rematch, leave, refresh };
}
