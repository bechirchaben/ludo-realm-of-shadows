// Journal de la partie : les derniers événements, le plus récent en haut. Pas
// de région aria-live ici : l'annonceur de l'écran s'en charge, sans répéter.

import { Component, followStore } from "../../../../framework-js/src/framework.js";

export class JournalPanel extends Component {
  static propTypes = { store: "object" }; // game/gameStore.js : journal

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ journal }) => ({ journal }));
  }

  render() {
    return {
      tag: "section",
      props: { id: "journal", class: "journal", "aria-labelledby": "journal-title" },
      children: [
        { tag: "h2", props: { id: "journal-title", class: "journal__title" }, children: ["Journal"] },
        {
          tag: "ol",
          props: { class: "journal__list" },
          children: this.state.journal.map(({ id, text }) => (
            { tag: "li", key: id, props: { class: "journal__line" }, children: [text] }
          )),
        },
      ],
    };
  }
}
