// Journal de la partie : les derniers événements, le plus récent en haut. Pas
// de région aria-live ici : l'annonceur de l'écran s'en charge, sans répéter.

import { JOURNAL_LENGTH } from "../config/constants.js";

/** @param {{id: string, titleId: string}} options */
export function journalPanelStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "journal", "aria-labelledby": titleId },
    children: [
      { tag: "h2", props: { id: titleId, class: "journal__title" }, children: ["Journal"] },
      { tag: "ol", props: { class: "journal__list" } },
    ],
  };
}

/** @param {HTMLElement} panel */
export function setupJournalPanel(panel) {
  const list = panel.querySelector(".journal__list");
  return {
    add(message) {
      const line = document.createElement("li");
      line.className = "journal__line";
      line.textContent = message;
      list.prepend(line);
      while (list.children.length > JOURNAL_LENGTH) list.lastElementChild.remove();
    },
  };
}
