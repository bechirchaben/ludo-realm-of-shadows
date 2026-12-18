// Compte à rebours du tour. Composant à part : lui seul se redessine plusieurs
// fois par seconde. À zéro, on attend simplement le serveur : lui seul fait passer
// la main.

import { Component } from "../../../../framework-js/src/framework.js";
import { TIMER_REFRESH_MS } from "../config/constants.js";
import { isMyTurn } from "../game/gameState.js";
import { isLow, remainingAt, remainingRatio, secondsLeft } from "./countdown.js";

export class TurnTimer extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game et receivedAt
    onLow: "function", // (secondes) : une fois par tour à moi, quand il reste peu de temps
  };

  // ms : temps restant, null tant qu'aucun tour n'a été affiché.
  state = { hasTurn: true, ms: null, durationMs: 1 };

  game = null; // partie dont on compte le temps
  start = null; // départ du compte : { playerId, remainingMs, durationMs, receivedAt }
  wasLow = false;

  constructor(props) {
    super(props);
    // subscribe et pas followStore : le compte repart à chaque état reçu, même si
    // c'est le même joueur et la même durée.
    props.store.subscribe(this.restart, { signal: this.signal });
    // Minuteur ajouté en cours de partie (fenêtre des attaques) : il part de l'état connu.
    this.restart(props.store.getState());
  }

  restart = ({ game, receivedAt }) => {
    if (game === this.game) return;
    this.game = game;
    this.stopTicks?.();
    this.setState({ hasTurn: game.turn !== null });
    if (!game.turn) return;
    if (this.start?.playerId !== game.turn.playerId) this.wasLow = false;
    this.start = { ...game.turn, receivedAt };
    this.stopTicks = this.every(TIMER_REFRESH_MS, this.tick);
    this.tick();
  };

  tick = () => {
    const ms = remainingAt(this.start, performance.now());
    const low = isLow(ms);
    this.setState({ ms, durationMs: this.start.durationMs });
    // Prévenir au moment où l'on passe sous le seuil, pas après coup (page
    // rechargée à la dernière seconde, temps déjà écoulé).
    if (low && !this.wasLow && ms > 0 && isMyTurn(this.game)) this.props.onLow(secondsLeft(ms));
    this.wasLow = low;
    if (ms === 0) this.stopTicks();
  };

  render() {
    const { hasTurn, ms, durationMs } = this.state;
    const isStarted = ms !== null;
    const text = ms > 0 ? `${secondsLeft(ms)} s restantes` : "Temps écoulé…";
    return {
      tag: "div",
      props: { class: isStarted && isLow(ms) ? "timer timer--low" : "timer", hidden: !hasTurn },
      children: [
        // role="timer" : lu à la demande, jamais annoncé chaque seconde.
        { tag: "p", props: { class: "timer__value", role: "timer" }, children: [isStarted && text] },
        {
          tag: "div",
          props: { class: "timer__track", "aria-hidden": "true" },
          children: [{
            tag: "div",
            props: {
              class: "timer__bar",
              style: isStarted ? `scale: ${remainingRatio(ms, durationMs)} 1;` : null,
            },
          }],
        },
      ],
    };
  }
}
