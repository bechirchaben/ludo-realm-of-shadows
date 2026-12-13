// Salle d'attente : le code de la partie, le lien d'invitation à copier et le
// nombre de joueurs arrivés. La partie commence seule au 4e joueur.

import { MAX_PLAYERS } from "../config/constants.js";
import { inviteLink } from "./entryRules.js";

/** @param {{id: string, titleId: string}} options */
export function waitingPanelStructure({ id, titleId }) {
  const linkId = `${id}-link`;
  return {
    tag: "section",
    props: { id, class: "waiting", "aria-labelledby": titleId, hidden: "" },
    children: [
      { tag: "h2", props: { id: titleId, class: "waiting__title", tabindex: "-1" }, children: ["En attente des joueurs"] },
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
          { tag: "button", props: { type: "button", class: "button button--primary waiting__copy" }, children: ["Copier le lien"] },
        ],
      },
      { tag: "p", props: { class: "waiting__message" } },
    ],
  };
}

/**
 * @param {HTMLElement} panel
 * @param {{announce: (message: string) => void}} options
 */
export function setupWaitingPanel(panel, { announce }) {
  const link = panel.querySelector(".waiting__link");
  const button = panel.querySelector(".waiting__copy");
  const message = panel.querySelector(".waiting__message");

  function tell(text) {
    message.textContent = text;
    announce(text);
  }

  async function copy() {
    try {
      await navigator.clipboard.writeText(link.value);
      tell("Lien copié : envoyez-le à vos amis.");
    } catch {
      // Presse-papiers absent (adresse sans https) ou refusé : on sélectionne
      // le lien pour que la personne le copie elle-même.
      link.focus();
      link.select();
      tell("Copie automatique impossible : le lien est sélectionné, copiez-le avec Ctrl + C.");
    }
  }
  button.addEventListener("click", copy);

  return {
    show(game) {
      const isWaiting = game.status === "waiting";
      panel.hidden = !isWaiting;
      if (!isWaiting) return;
      const missing = MAX_PLAYERS - game.players.length;
      panel.querySelector(".waiting__code").textContent = game.code;
      panel.querySelector(".waiting__count").textContent =
        `${game.players.length}/${MAX_PLAYERS} joueurs. La partie commencera toute seule `
        + `quand ${missing > 1 ? `${missing} autres joueurs auront` : "le dernier joueur aura"} rejoint.`;
      link.value = inviteLink(window.location.href, game.code);
    },
    focus: () => panel.querySelector(".waiting__title").focus(),
    dispose() {
      button.removeEventListener("click", copy);
    },
  };
}
