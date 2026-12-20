// Panneau « Tour » : à qui de jouer, ce qui est attendu, les effets des cartes sur
// ce tour, le compteur du jour et de la nuit, le temps restant et le dernier fait marquant,
// les mêmes pour tous les joueurs.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { turnEffects } from "../cards/cardMessages.js";
import { activePlayer, isMyTurn } from "../game/gameState.js";
import { turnInstruction, turnTitle } from "../game/gameMessages.js";
import { NightClock } from "../night/nightClock.js";
import { TurnTimer } from "./turnTimer.js";

export class TurnPanel extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, highlight et focus
    onLow: "function", // voir TurnTimer
  };

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ game, highlight, focus }) => ({ game, highlight, focus }));
  }

  didUpdate(oldProps, oldState) {
    const { focus } = this.state;
    if (focus !== oldState.focus && focus.on === "turn") this.title.focus();
  }

  render() {
    const { store, onLow } = this.props;
    const { game, highlight } = this.state;
    return {
      tag: "section",
      props: {
        id: "turn",
        class: game && isMyTurn(game) ? "turn-panel turn-panel--mine" : "turn-panel",
        "aria-labelledby": "turn-title",
        dataCamp: game && activePlayer(game)?.camp,
        hidden: !game || game.status === "waiting",
      },
      children: [
        {
          tag: "h2",
          props: {
            id: "turn-title", class: "turn-panel__title", tabindex: "-1",
            ref: (element) => { this.title = element; },
          },
          children: [game && turnTitle(game)],
        },
        { tag: "p", props: { class: "turn-panel__instruction" }, children: [game && turnInstruction(game)] },
        // Jour et nuit : le même compteur pour tous les joueurs.
        { tag: NightClock, props: { clock: game?.clock ?? null } },
        // Dé pipé, tour en plus… : en toutes lettres. Pas de région aria-live : la carte
        // jouée est déjà annoncée.
        {
          tag: "p",
          props: { class: "turn-panel__effects" },
          children: [game ? turnEffects(game).join(" · ") : ""],
        },
        { tag: TurnTimer, props: { store, onLow } },
        // Sur mobile, le journal est plus bas. Pas de région aria-live : l'annonceur
        // l'a déjà lu.
        {
          tag: "p",
          props: { class: "turn-panel__highlight" },
          children: [highlight && `Dernier fait marquant : ${highlight}`],
        },
      ],
    };
  }
}
