// Annonces pour les lecteurs d'écran, dans une région aria-live="polite". Elle est
// présente dès le départ : une région ajoutée en même temps que son message n'est
// pas toujours lue.

import { Component } from "../../../../framework-js/src/framework.js";
import { ANNOUNCE_DELAY_MS } from "../config/constants.js";

export class Announcer extends Component {
  static propTypes = { store: "object" }; // game/gameStore.js : announcement

  state = { text: null };

  pending = []; // messages qui attendent d'être écrits

  constructor(props) {
    super(props);
    this.heard = props.store.getState().announcement;
    // subscribe et pas followStore : deux annonces faites à la suite ne donnent
    // qu'un rendu, et la première serait perdue.
    props.store.subscribe(this.listen, { signal: this.signal });
  }

  listen = ({ announcement }) => {
    if (announcement === this.heard) return;
    this.heard = announcement;
    this.announce(announcement.text);
  };

  /**
   * On vide la région puis on écrit le message après un court délai : sans cela, le
   * même message répété (Entrée deux fois sur la même case) ne serait pas relu. Deux
   * messages demandés presque en même temps sont lus l'un après l'autre.
   */
  announce(text) {
    this.cancelWriting?.();
    this.pending.push(text);
    this.setState({ text: null });
    this.cancelWriting = this.after(ANNOUNCE_DELAY_MS, () => {
      this.setState({ text: this.pending.join(" ") });
      this.pending = [];
    });
  }

  render() {
    return {
      tag: "p",
      props: { id: "announcer", class: "visually-hidden", "aria-live": "polite", "aria-atomic": "true" },
      children: [this.state.text],
    };
  }
}
