// Passe d'un écran à l'autre : l'accueil, ou la partie de cet onglet si une
// session est gardée (page rechargée).

import { clearSession, loadSession, saveSession } from "../api/session.js";
import { codeFromUrl } from "../lobby/entryRules.js";
import { mountHomeScreen } from "../lobby/homeScreen.js";
import { mountGameScreen } from "./gameScreen.js";

const SESSION_LOST = "Cette partie n'est plus accessible depuis cet onglet. "
  + "Créez une partie ou rejoignez-en une autre.";

const LEFT = "Vous avez quitté la partie.";

const NO_SCREEN = () => {};

/**
 * @param {HTMLElement} root conteneur de l'application
 * @param {{onFatalError: (error: unknown) => void}} options appelé si un écran
 *   ne peut pas s'afficher : jamais de page vide sans explication
 */
export function startApp(root, { onFatalError }) {
  let unmount = NO_SCREEN;

  /** Remplace l'écran affiché. */
  function show(mount) {
    try {
      unmount();
      unmount = NO_SCREEN;
      unmount = mount();
    } catch (error) {
      onFatalError(error);
    }
  }

  function showHome({ code = "", notice = null, takesFocus = false }) {
    show(() => mountHomeScreen(root, { code, notice, takesFocus, onEnter: enterGame }));
  }

  function showGame(session, first) {
    show(() => mountGameScreen(root, {
      session,
      first,
      onRematch: enterGame,
      onLeft: () => leaveGame(LEFT),
      onSessionLost: () => leaveGame(SESSION_LOST),
    }));
  }

  function enterGame({ token, playerId, game, events }) {
    const session = { gameId: game.id, playerId, token, code: game.code };
    saveSession(session);
    // Le code du lien d'invitation a servi : on le retire de l'adresse.
    window.history.replaceState(null, "", window.location.pathname);
    showGame(session, { game, events });
  }

  function leaveGame(notice) {
    clearSession();
    showHome({ notice, takesFocus: true });
  }

  // Un lien d'invitation vers une autre partie passe avant la session gardée.
  const code = codeFromUrl(window.location.href);
  const session = loadSession();
  if (session && (!code || code === session.code)) showGame(session, null);
  else showHome({ code });
}
