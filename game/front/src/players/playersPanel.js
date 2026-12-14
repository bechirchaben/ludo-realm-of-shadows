// Panneau des joueurs : nom, camp (couleur, motif et nom), personnages par
// zone, rang, et joueur dont c'est le tour. Reconstruit à chaque nouvel état.

import generateStructure from "../../../../framework-js/src/core/generateStructure.js";
import { CAMPS, MAX_PLAYERS } from "../config/constants.js";
import { countPawns, describeCounts, rankLabel } from "./playerStats.js";

const campsById = new Map(CAMPS.map((camp) => [camp.id, camp]));

/** @param {{id: string, titleId: string}} options */
export function playersPanelStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "players-panel", "aria-labelledby": titleId },
    children: [
      { tag: "h2", props: { id: titleId, class: "players-panel__title" }, children: ["Joueurs"] },
      { tag: "ul", props: { class: "players-panel__list" } },
    ],
  };
}

const text = (tag, className, content) => ({ tag, props: { class: className }, children: [content] });

/** Ligne d'un joueur. */
function playerStructure(player, { isYou, isActive }) {
  const name = isYou ? `${player.name} (vous)` : player.name;
  const camp = `Camp ${campsById.get(player.camp).name}`;
  const details = player.left
    ? [text("p", "player__details", camp), text("p", "player__left", "A quitté la partie")]
    : [text("p", "player__details", `${camp} : ${describeCounts(countPawns(player.pawns))}`)];
  const badges = [];
  if (player.rank !== null) badges.push(text("span", "player__badge", rankLabel(player.rank)));
  if (isActive) {
    badges.push(text("span", "player__badge player__badge--turn", isYou ? "À vous" : "Joue"));
  }
  return {
    tag: "li",
    props: {
      class: `player${isActive ? " player--active" : ""}${player.left ? " player--left" : ""}`,
      dataCamp: player.camp,
      ...(isActive ? { "aria-current": "true" } : {}),
    },
    children: [
      // Échantillon du camp : même disque et même motif d'anneau que ses pions.
      { tag: "span", props: { class: "player__camp-mark", "aria-hidden": "true" } },
      {
        tag: "div",
        props: { class: "player__text" },
        children: [text("p", "player__name", name), ...details],
      },
      { tag: "div", props: { class: "player__badges" }, children: badges },
    ],
  };
}

const FREE_SEAT = {
  tag: "li",
  props: { class: "player player--free" },
  children: ["Place libre"],
};

/** @param {HTMLElement} panel */
export function setupPlayersPanel(panel) {
  const list = panel.querySelector(".players-panel__list");
  return {
    show(game) {
      const rows = game.players.map((player) =>
        playerStructure(player, {
          isYou: player.id === game.you,
          isActive: game.turn?.playerId === player.id,
        })
      );
      // Une fois la partie lancée, plus personne ne peut prendre une place.
      while (game.status === "waiting" && rows.length < MAX_PLAYERS) rows.push(FREE_SEAT);
      list.replaceChildren(...rows.map(generateStructure));
    },
  };
}
