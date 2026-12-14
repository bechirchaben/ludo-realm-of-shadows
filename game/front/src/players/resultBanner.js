// Bandeau du résultat : le vainqueur dès qu'il est connu (la partie continue
// pour le classement), puis le classement complet et « Relancer la partie ».
// Relancer mène à une nouvelle salle d'attente ; les autres joueurs y viennent
// avec le même bouton, devenu « Rejoindre la nouvelle partie ».

import { actionErrorMessage, NetworkError } from "../api/apiErrors.js";
import { ranking } from "../game/gameState.js";
import { rankingText, rematchLabel, resultText, resultTitle } from "./resultMessages.js";

const SENDING_TEXT = "Un instant…";
const NEW_GAME_OPEN = "Une nouvelle partie est ouverte.";

/** @param {{id: string, titleId: string}} options */
export function resultBannerStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "result", "aria-labelledby": titleId, hidden: "" },
    children: [
      { tag: "h2", props: { id: titleId, class: "result__title", tabindex: "-1" } },
      { tag: "p", props: { class: "result__text" } },
      { tag: "ol", props: { class: "result__list" } },
      // Pas de région aria-live : l'annonceur de l'écran lit déjà ces messages.
      { tag: "p", props: { class: "result__news", hidden: "" } },
      { tag: "button", props: { type: "button", class: "button button--primary result__rematch" } },
      { tag: "p", props: { class: "result__message" } },
    ],
  };
}

/** Ligne du classement, avec la couleur et le motif du camp. */
function rankingLine(player, isYou) {
  const line = document.createElement("li");
  line.className = "result__line";
  line.dataset.camp = player.camp;
  line.textContent = rankingText(player, isYou);
  return line;
}

/**
 * @param {HTMLElement} banner
 * @param {{
 *   askRematch: () => Promise<object|null>,
 *   onRematch: (entry: object) => void,
 *   announce: (message: string) => void
 * }} options askRematch : demande au serveur ; rend l'entrée dans la nouvelle
 *   partie, null s'il n'y a rien à faire, ou lève une erreur
 */
export function setupResultBanner(banner, { askRematch, onRematch, announce }) {
  const title = banner.querySelector(".result__title");
  const text = banner.querySelector(".result__text");
  const list = banner.querySelector(".result__list");
  const news = banner.querySelector(".result__news");
  const button = banner.querySelector(".result__rematch");
  const message = banner.querySelector(".result__message");
  let shownGame = null;
  let rematchMessage = NEW_GAME_OPEN;
  let sending = false;
  let disposed = false;
  // Vrai si le message affiché parle d'un serveur qui ne répond pas.
  let showsNetworkError = false;

  function showMessage(content, isNetworkError = false) {
    showsNetworkError = isNetworkError;
    message.textContent = content ?? "";
    if (content) announce(content);
  }

  /** aria-disabled plutôt que disabled : le bouton garde le focus clavier. */
  function refreshButton() {
    button.setAttribute("aria-disabled", String(sending));
    button.textContent = sending ? SENDING_TEXT : rematchLabel(shownGame);
  }

  async function rematch() {
    if (sending) return;
    sending = true;
    showMessage(null);
    refreshButton();
    let entry = null;
    try {
      entry = await askRematch();
    } catch (error) {
      if (!disposed) showMessage(actionErrorMessage(error), error instanceof NetworkError);
    } finally {
      sending = false;
      if (!disposed) refreshButton();
    }
    // Hors du try : une erreur de l'écran suivant n'est pas un échec d'envoi.
    if (entry && !disposed) onRematch(entry);
  }

  button.addEventListener("click", rematch);

  return {
    show(game) {
      const heading = resultTitle(game);
      const isOver = game.status === "finished";
      banner.hidden = heading === null;
      if (heading === null) return;
      // La partie a changé (quelqu'un relance ou part) : l'ancien message ne vaut plus.
      if (shownGame && game.version !== shownGame.version) showMessage(null);
      shownGame = game;
      title.textContent = heading;
      text.textContent = resultText(game);
      list.hidden = !isOver;
      list.replaceChildren(
        ...(isOver ? ranking(game) : []).map((player) => rankingLine(player, player.id === game.you))
      );
      news.hidden = !game.rematch;
      news.textContent = game.rematch ? rematchMessage : "";
      button.hidden = !isOver;
      refreshButton();
    },
    /** Dit qui a relancé, ex. « Alice relance une partie. » (inconnu après un rechargement). */
    setRematchMessage(content) {
      rematchMessage = content;
    },
    focus: () => title.focus(),
    /** Le serveur répond de nouveau : le message de panne ne vaut plus. */
    connectionRestored() {
      if (showsNetworkError) showMessage(null);
    },
    dispose() {
      disposed = true;
      button.removeEventListener("click", rematch);
    },
  };
}
