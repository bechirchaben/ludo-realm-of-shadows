// Bandeau du résultat : le vainqueur dès qu'il est connu (la partie continue
// pour le classement), puis le classement complet et « Relancer la partie ».
// Relancer mène à une nouvelle salle d'attente ; les autres joueurs y viennent
// avec le même bouton, devenu « Rejoindre la nouvelle partie ».

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { ranking, winner } from "../game/gameState.js";
import { errorMessage, messageText } from "../ui/panelMessage.js";
import { rankingText, rematchLabel, resultText, resultTitle } from "./resultMessages.js";

const SENDING_TEXT = "Un instant…";
const NEW_GAME_OPEN = "Une nouvelle partie est ouverte.";

/** Ligne du classement, avec la couleur et le motif du camp. */
const rankingLine = (game) => (player) => ({
  tag: "li",
  key: player.id,
  props: { class: "result__line", dataCamp: player.camp },
  children: [rankingText(player, player.id === game.you)],
});

export class ResultBanner extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, rematchNews, focus et reconnections
    askRematch: "function", // demande au serveur : rend l'entrée dans la nouvelle partie, ou null
    onRematch: "function", // reçoit cette entrée
    announce: "function",
  };

  constructor(props) {
    super(props);
    this.state = { isSending: false, message: null };
    followStore(this, props.store, ({ game, rematchNews, focus, reconnections }) =>
      ({ game, rematchNews, focus, reconnections }));
  }

  didUpdate(oldProps, oldState) {
    const { focus } = this.state;
    if (focus !== oldState.focus && focus.on === "result") this.title.focus();
  }

  rematch = async () => {
    if (this.state.isSending) return;
    const { askRematch, onRematch, announce } = this.props;
    this.setState({ isSending: true, message: null });
    let entry = null;
    try {
      entry = await askRematch();
    } catch (error) {
      if (this.signal.aborted) return;
      const { game, reconnections } = this.state;
      const message = errorMessage(error, game.version, reconnections);
      this.setState({ message });
      if (message) announce(message.text);
    }
    this.setState({ isSending: false });
    if (entry && !this.signal.aborted) onRematch(entry);
  };

  /** Le contenu n'existe que lorsqu'il y a un vainqueur. */
  renderContent() {
    const { game, rematchNews, reconnections, isSending, message } = this.state;
    const isOver = game.status === "finished";
    return [
      {
        tag: "h2",
        props: {
          id: "result-title", class: "result__title", tabindex: "-1",
          ref: (element) => { this.title = element; },
        },
        children: [resultTitle(game)],
      },
      { tag: "p", props: { class: "result__text" }, children: [resultText(game)] },
      {
        tag: "ol",
        props: { class: "result__list", hidden: !isOver },
        children: isOver ? ranking(game).map(rankingLine(game)) : [],
      },
      // Pas de région aria-live : l'annonceur de l'écran lit déjà ces messages.
      {
        tag: "p",
        props: { class: "result__news", hidden: !game.rematch },
        children: [game.rematch && (rematchNews ?? NEW_GAME_OPEN)],
      },
      {
        // aria-disabled plutôt que disabled : le bouton garde le focus clavier.
        tag: "button",
        props: {
          type: "button", class: "button button--primary result__rematch",
          "aria-disabled": isSending, hidden: !isOver, onClick: this.rematch,
        },
        children: [isSending ? SENDING_TEXT : rematchLabel(game)],
      },
      {
        tag: "p",
        props: { class: "result__message" },
        children: [messageText(message, game.version, reconnections)],
      },
    ];
  }

  render() {
    const { game } = this.state;
    const hasWinner = game !== null && winner(game) !== null;
    return {
      tag: "section",
      props: { id: "result", class: "result", "aria-labelledby": "result-title", hidden: !hasWinner },
      children: hasWinner ? this.renderContent() : [],
    };
  }
}
