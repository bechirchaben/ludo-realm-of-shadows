// Phrase de l'écran de partie, cachée quand il n'y a rien à dire : bandeau de
// connexion et « Case sélectionnée ». Pas de région aria-live : l'annonceur lit
// déjà ces messages.

import { Component, followStore } from "../../../../framework-js/src/framework.js";

export class NoticeLine extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js
    field: "string", // champ du store qui contient la phrase, ou null
    id: "string",
    class: "string",
  };

  constructor(props) {
    super(props);
    followStore(this, props.store, (state) => ({ text: state[props.field] }));
  }

  render() {
    const { text } = this.state;
    return { tag: "p", props: { id: this.props.id, class: this.props.class, hidden: !text }, children: [text] };
  }
}
