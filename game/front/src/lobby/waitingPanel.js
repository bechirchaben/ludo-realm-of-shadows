// Salle d'attente : le nombre de joueurs arrivés, le code de la partie, le lien
// d'invitation à copier et, pour l'hôte, le bouton « Lancer la partie ». La
// partie ne commence jamais seule : le serveur attend la demande de l'hôte.

import { actionErrorMessage, NetworkError } from "../api/apiErrors.js";
import { playerCount, waitingAdvice } from "../game/gameMessages.js";
import { canStart, isHost } from "../game/gameState.js";
import { inviteLink } from "./entryRules.js";

const PRIMARY_CLASS = "button--primary";
const START_TEXT = "Lancer la partie";
const STARTING_TEXT = "Lancement…";

/** @param {{id: string, titleId: string}} options */
export function waitingPanelStructure({ id, titleId }) {
  const linkId = `${id}-link`;
  const adviceId = `${id}-advice`;
  return {
    tag: "section",
    props: { id, class: "waiting", "aria-labelledby": titleId, hidden: "" },
    children: [
      { tag: "h2", props: { id: titleId, class: "waiting__title", tabindex: "-1" }, children: ["Salle d'attente"] },
      { tag: "p", props: { class: "waiting__count" } },
      {
        tag: "p",
        props: { class: "waiting__code-line" },
        children: ["Code de la partie : ", { tag: "strong", props: { class: "waiting__code" } }],
      },
      {
        tag: "div",
        props: { class: "waiting__invite" },
        children: [
          { tag: "label", props: { for: linkId, class: "waiting__label" }, children: ["Lien d'invitation"] },
          { tag: "input", props: { id: linkId, type: "text", readonly: "", class: "waiting__link" } },
          { tag: "button", props: { type: "button", class: "button waiting__button waiting__copy" }, children: ["Copier le lien"] },
        ],
      },
      { tag: "p", props: { id: adviceId, class: "waiting__advice" } },
      // Relié au conseil juste au-dessus : il dit pourquoi le bouton est inactif.
      {
        tag: "button",
        props: {
          type: "button", class: "button button--lg waiting__button waiting__start",
          "aria-describedby": adviceId, "aria-disabled": "true", hidden: "",
        },
        children: [START_TEXT],
      },
      { tag: "p", props: { class: "waiting__message" } },
    ],
  };
}

/**
 * @param {HTMLElement} panel
 * @param {{
 *   onStart: () => Promise<boolean>,
 *   announce: (message: string) => void
 * }} options onStart : demande au serveur de lancer la partie ; lève une erreur
 *   en cas de refus ou d'échec
 */
export function setupWaitingPanel(panel, { onStart, announce }) {
  const link = panel.querySelector(".waiting__link");
  const copyButton = panel.querySelector(".waiting__copy");
  const startButton = panel.querySelector(".waiting__start");
  const message = panel.querySelector(".waiting__message");
  let startable = false;
  let starting = false;
  let shownVersion = null;
  // Vrai si le message affiché parle d'un serveur qui ne répond pas.
  let showsNetworkError = false;

  function showMessage(text, isNetworkError = false) {
    showsNetworkError = isNetworkError;
    message.textContent = text ?? "";
    if (text) announce(text);
  }

  async function copy() {
    try {
      await navigator.clipboard.writeText(link.value);
      showMessage("Lien copié : envoyez-le à vos amis.");
    } catch {
      // Presse-papiers absent (adresse sans https) ou refusé : on sélectionne
      // le lien pour que la personne le copie elle-même.
      link.focus();
      link.select();
      showMessage("Copie automatique impossible : le lien est sélectionné, copiez-le avec Ctrl + C.");
    }
  }

  /**
   * Une seule action principale à la fois : copier le lien, puis lancer la
   * partie dès que c'est possible. aria-disabled plutôt que disabled : le bouton
   * garde le focus clavier.
   */
  function refreshButtons() {
    startButton.setAttribute("aria-disabled", String(!startable || starting));
    startButton.textContent = starting ? STARTING_TEXT : START_TEXT;
    startButton.classList.toggle(PRIMARY_CLASS, startable);
    copyButton.classList.toggle(PRIMARY_CLASS, !startable);
  }

  async function start() {
    if (!startable || starting) return;
    starting = true;
    showMessage(null);
    refreshButtons();
    try {
      // Accepté : le bouton reste occupé jusqu'à ce que l'écran de jeu arrive.
      await onStart();
    } catch (error) {
      starting = false;
      refreshButtons();
      showMessage(actionErrorMessage(error), error instanceof NetworkError);
    }
  }

  copyButton.addEventListener("click", copy);
  startButton.addEventListener("click", start);

  return {
    show(game) {
      const isWaiting = game.status === "waiting";
      panel.hidden = !isWaiting;
      if (!isWaiting) return;
      // La partie a changé (un joueur est arrivé) : l'ancien message ne vaut plus.
      if (shownVersion !== null && game.version !== shownVersion) showMessage(null);
      shownVersion = game.version;
      panel.querySelector(".waiting__count").textContent = `${playerCount(game)}.`;
      panel.querySelector(".waiting__code").textContent = game.code;
      panel.querySelector(".waiting__advice").textContent = waitingAdvice(game);
      link.value = inviteLink(window.location.href, game.code);
      startable = canStart(game);
      startButton.hidden = !isHost(game);
      refreshButtons();
    },
    focus: () => panel.querySelector(".waiting__title").focus(),
    /** Le serveur répond de nouveau : le message de panne ne vaut plus. */
    connectionRestored() {
      if (showsNetworkError) showMessage(null);
    },
    dispose() {
      copyButton.removeEventListener("click", copy);
      startButton.removeEventListener("click", start);
    },
  };
}
