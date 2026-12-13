// Bandeau du résultat : le vainqueur dès qu'il est connu (la partie continue
// pour le classement), puis le classement complet et « Nouvelle partie ».

import { winner, ranking } from "../game/gameState.js";
import { rankLabel } from "./playerStats.js";

/** @param {{id: string, titleId: string}} options */
export function resultBannerStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "result", "aria-labelledby": titleId, hidden: "" },
    children: [
      { tag: "h2", props: { id: titleId, class: "result__title", tabindex: "-1" } },
      { tag: "p", props: { class: "result__text" } },
      { tag: "ol", props: { class: "result__list" } },
      { tag: "button", props: { type: "button", class: "button button--primary result__new-game" }, children: ["Nouvelle partie"] },
    ],
  };
}

/** Ligne du classement : « 1er », camp, nom. */
function rankingLine(player, isYou) {
  const line = document.createElement("li");
  line.className = "result__line";
  line.dataset.camp = player.camp;
  line.textContent = `${rankLabel(player.rank)} : ${player.name}${isYou ? " (vous)" : ""}`;
  return line;
}

/**
 * @param {HTMLElement} banner
 * @param {{onNewGame: () => void}} options
 */
export function setupResultBanner(banner, { onNewGame }) {
  const title = banner.querySelector(".result__title");
  const text = banner.querySelector(".result__text");
  const list = banner.querySelector(".result__list");
  const button = banner.querySelector(".result__new-game");
  button.addEventListener("click", onNewGame);

  return {
    show(game) {
      const first = winner(game);
      const isOver = game.status === "finished";
      banner.hidden = !first;
      if (!first) return;
      title.textContent = first.id === game.you ? "Vous avez gagné !" : `${first.name} a gagné !`;
      text.textContent = isOver
        ? "La partie est terminée. Classement :"
        : "La partie continue pour les places suivantes.";
      list.hidden = !isOver;
      button.hidden = !isOver;
      list.replaceChildren(
        ...(isOver ? ranking(game) : []).map((player) => rankingLine(player, player.id === game.you))
      );
    },
    focus: () => title.focus(),
    dispose: () => button.removeEventListener("click", onNewGame),
  };
}
