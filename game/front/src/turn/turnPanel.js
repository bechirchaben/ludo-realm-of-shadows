// Panneau « Tour » : à qui de jouer, ce qui est attendu, et le temps restant,
// les mêmes pour tous les joueurs. À zéro, on attend simplement le serveur : lui
// seul fait passer la main.

import { TIMER_REFRESH_MS } from "../config/constants.js";
import { activePlayer, isMyTurn } from "../game/gameState.js";
import { turnInstruction, turnTitle } from "../game/gameMessages.js";
import { isLow, remainingAt, remainingRatio, secondsLeft } from "./countdown.js";

const LOW_CLASS = "timer--low";
const MINE_CLASS = "turn-panel--mine";

/** @param {{id: string, titleId: string}} options */
export function turnPanelStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "turn-panel", "aria-labelledby": titleId, hidden: "" },
    children: [
      { tag: "h2", props: { id: titleId, class: "turn-panel__title", tabindex: "-1" } },
      { tag: "p", props: { class: "turn-panel__instruction" } },
      {
        tag: "div",
        props: { class: "timer" },
        children: [
          // role="timer" : lu à la demande, jamais annoncé chaque seconde.
          { tag: "p", props: { class: "timer__value", role: "timer" } },
          {
            tag: "div",
            props: { class: "timer__track", "aria-hidden": "true" },
            children: [{ tag: "div", props: { class: "timer__bar" } }],
          },
        ],
      },
      // Dernier événement marquant, sur mobile où le journal est plus bas. Pas
      // de région aria-live : l'annonceur l'a déjà lu.
      { tag: "p", props: { class: "turn-panel__highlight" } },
    ],
  };
}

/**
 * @param {HTMLElement} panel
 * @param {{onLow: (seconds: number, isMine: boolean) => void}} options appelé une
 *   fois par tour, quand il reste peu de temps
 */
export function setupTurnPanel(panel, { onLow }) {
  const title = panel.querySelector(".turn-panel__title");
  const instruction = panel.querySelector(".turn-panel__instruction");
  const highlight = panel.querySelector(".turn-panel__highlight");
  const timer = panel.querySelector(".timer");
  const value = panel.querySelector(".timer__value");
  const bar = panel.querySelector(".timer__bar");

  let interval = null;
  let start = null;
  let wasLow = false;

  function tick() {
    const ms = remainingAt(start, performance.now());
    const seconds = secondsLeft(ms);
    value.textContent = seconds > 0 ? `${seconds} s restantes` : "Temps écoulé…";
    bar.style.scale = `${remainingRatio(ms, start.durationMs)} 1`;
    const low = isLow(ms);
    timer.classList.toggle(LOW_CLASS, low);
    // Prévenir au moment où l'on passe sous le seuil, pas après coup (page
    // rechargée à la dernière seconde, temps déjà écoulé).
    if (low && !wasLow && seconds > 0) onLow(seconds, start.isMine);
    wasLow = low;
    if (ms === 0) stopTimer();
  }

  function stopTimer() {
    clearInterval(interval);
    interval = null;
  }

  /** @param {{game: object, receivedAt: number}} update */
  function show({ game, receivedAt }) {
    const player = activePlayer(game);
    title.textContent = turnTitle(game);
    instruction.textContent = turnInstruction(game);
    panel.classList.toggle(MINE_CLASS, isMyTurn(game));
    if (player) panel.dataset.camp = player.camp;
    else delete panel.dataset.camp;
    stopTimer();
    timer.hidden = !game.turn;
    if (!game.turn) return;
    const { remainingMs, durationMs, playerId } = game.turn;
    if (start?.playerId !== playerId) wasLow = false;
    start = { remainingMs, durationMs, receivedAt, playerId, isMine: isMyTurn(game) };
    interval = setInterval(tick, TIMER_REFRESH_MS);
    tick();
  }

  /** @param {string} message phrase du journal à répéter */
  function showHighlight(message) {
    highlight.textContent = `Dernier fait marquant : ${message}`;
  }

  return { show, showHighlight, focus: () => title.focus(), dispose: stopTimer };
}
