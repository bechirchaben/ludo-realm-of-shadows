// Panneau des joueurs : nom, camp (couleur, motif et nom), personnages par
// zone, nombre de cartes (jamais lesquelles), Lancer maudit ou tour sauté qui l'attend, rang, et
// joueur dont c'est le tour. Pour les autres joueurs, discrètement, leurs pouvoirs en recharge
// (« Mage : recharge 2 ») ; les miens sont sur mes tuiles de pouvoir.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { CURSED_TEXT, handCountText } from "../cards/cardMessages.js";
import { CAMPS, MAX_PLAYERS } from "../config/constants.js";
import { cooldownNotes } from "../powers/cooldown.js";
import { SKIP_TEXT } from "../traps/trapMessages.js";
import { countPawns, describeCounts, rankLabel } from "./playerStats.js";

const campsById = new Map(CAMPS.map((camp) => [camp.id, camp]));

const text = (tag, className, content) => ({ tag, props: { class: className }, children: [content] });

/**
 * Cartes en main (le nombre seulement), pouvoirs en recharge d'un autre joueur, Lancer maudit
 * et Fosse piégée, une fois la partie lancée.
 */
function cardLines(player, isPlaying, isYou) {
  if (!isPlaying) return [];
  const lines = [text("p", "player__details", `Cartes\u00a0: ${handCountText(player.handCount)}`)];
  const cooldowns = isYou ? [] : cooldownNotes(player);
  if (cooldowns.length > 0) lines.push(text("p", "player__details player__cooldowns", cooldowns.join(", ")));
  if (player.cursed) lines.push(text("p", "player__cursed", CURSED_TEXT));
  if (player.skipNext) lines.push(text("p", "player__skip", SKIP_TEXT));
  return lines;
}

/** Composant : ligne d'un joueur. */
function PlayerLine({ player, isYou, isActive, isPlaying }) {
  const name = isYou ? `${player.name} (vous)` : player.name;
  const camp = `Camp ${campsById.get(player.camp).name}`;
  const details = player.left
    ? [text("p", "player__details", camp), text("p", "player__left", "A quitté la partie")]
    : [text("p", "player__details", `${camp} : ${describeCounts(countPawns(player.pawns))}`),
      ...cardLines(player, isPlaying, isYou)];
  const badges = [];
  if (player.rank !== null) badges.push(text("span", "badge player__badge", rankLabel(player.rank)));
  if (isActive) {
    badges.push(text("span", "badge badge--primary player__badge player__badge--turn", isYou ? "À vous" : "Joue"));
  }
  return {
    tag: "li",
    props: {
      class: `player${isActive ? " player--active" : ""}${player.left ? " player--left" : ""}`,
      dataCamp: player.camp,
      "aria-current": isActive ? "true" : null,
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

export class PlayersPanel extends Component {
  static propTypes = { store: "object" }; // game/gameStore.js : game

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ game }) => ({ game }));
  }

  renderList() {
    const { game } = this.state;
    if (!game) return [];
    const lines = game.players.map((player) => ({
      tag: PlayerLine,
      key: player.id,
      props: {
        player,
        isYou: player.id === game.you,
        isActive: game.turn?.playerId === player.id,
        isPlaying: game.status === "playing",
      },
    }));
    // Une fois la partie lancée, plus personne ne peut prendre une place.
    const freeSeats = game.status === "waiting" ? MAX_PLAYERS - lines.length : 0;
    return [lines, Array(freeSeats).fill(FREE_SEAT)];
  }

  render() {
    return {
      tag: "section",
      props: { id: "players", class: "players-panel", "aria-labelledby": "players-title" },
      children: [
        { tag: "h2", props: { id: "players-title", class: "players-panel__title" }, children: ["Joueurs"] },
        { tag: "ul", props: { class: "players-panel__list" }, children: this.renderList() },
      ],
    };
  }
}
