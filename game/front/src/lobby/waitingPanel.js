// Salle d'attente : le nombre de joueurs arrivés, le code de la partie, le lien
// d'invitation à copier et, pour l'hôte, le bouton « Lancer la partie ». La
// partie ne commence jamais seule : le serveur attend la demande de l'hôte.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { playerCount, waitingAdvice } from "../game/gameMessages.js";
import { canStart, isHost } from "../game/gameState.js";
import { errorMessage, messageText, panelMessage } from "../ui/panelMessage.js";
import { inviteLink } from "./entryRules.js";

const COPIED = "Lien copié : envoyez-le à vos amis.";
const COPY_REFUSED = "Copie automatique impossible : le lien est sélectionné, copiez-le avec Ctrl + C.";

/** Ce que le panneau suit. Une fois la partie lancée, il garde (caché) son dernier état. */
function selectWaiting({ game, focus, reconnections }) {
  const isWaiting = game?.status === "waiting";
  return { isWaiting, focus, reconnections, ...(isWaiting && { game }) };
}

export class WaitingPanel extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, focus et reconnections
    onStart: "function", // demande au serveur de lancer la partie ; lève une erreur en cas d'échec
    onGameStarted: "function", // la partie commence alors que le focus était ici
    announce: "function",
  };

  constructor(props) {
    super(props);
    this.state = { game: null, isStarting: false, message: null };
    followStore(this, props.store, selectWaiting);
  }

  didUpdate(oldProps, oldState) {
    const { isWaiting, focus } = this.state;
    if (focus !== oldState.focus && focus.on === "waiting") this.title.focus();
    if (oldState.isWaiting && !isWaiting && this.hadFocus) this.props.onGameStarted();
  }

  /** @param {object|null} message voir ui/panelMessage.js */
  showMessage(message) {
    this.setState({ message });
    if (message) this.props.announce(message.text);
  }

  copy = async () => {
    const say = (text) => this.showMessage(panelMessage(text, this.state.game.version));
    try {
      await navigator.clipboard.writeText(this.link.value);
      say(COPIED);
    } catch {
      // Presse-papiers absent (adresse sans https) ou refusé : on sélectionne
      // le lien pour que la personne le copie elle-même.
      if (this.signal.aborted) return;
      this.link.focus();
      this.link.select();
      say(COPY_REFUSED);
    }
  };

  start = async () => {
    if (!canStart(this.state.game) || this.state.isStarting) return;
    this.setState({ isStarting: true, message: null });
    try {
      // Accepté : le bouton reste occupé jusqu'à ce que l'écran de jeu arrive.
      await this.props.onStart();
    } catch (error) {
      const { game, reconnections } = this.state;
      this.setState({ isStarting: false });
      this.showMessage(errorMessage(error, game.version, reconnections));
    }
  };

  renderInvite(canLaunch) {
    const { game } = this.state;
    return {
      tag: "div",
      props: { class: "waiting__invite" },
      children: [
        { tag: "label", props: { for: "waiting-room-link", class: "waiting__label" }, children: ["Lien d'invitation"] },
        {
          tag: "input",
          props: {
            id: "waiting-room-link", type: "text", readonly: true, class: "waiting__link",
            value: inviteLink(window.location.href, game.code),
            ref: (element) => { this.link = element; },
          },
        },
        {
          // Une seule action principale à la fois : copier le lien, puis lancer la
          // partie dès que c'est possible.
          tag: "button",
          props: {
            type: "button",
            class: `button waiting__button waiting__copy ${canLaunch ? "button--outline" : "button--primary"}`,
            onClick: this.copy,
          },
          children: ["Copier le lien"],
        },
      ],
    };
  }

  renderContent() {
    const { game, isStarting, message, reconnections } = this.state;
    const canLaunch = canStart(game);
    return [
      {
        tag: "h2",
        props: {
          id: "waiting-title", class: "waiting__title", tabindex: "-1",
          ref: (element) => { this.title = element; },
        },
        children: ["Salle d'attente"],
      },
      { tag: "p", props: { class: "waiting__count" }, children: [`${playerCount(game)}.`] },
      {
        tag: "p",
        props: { class: "waiting__code-line" },
        children: ["Code de la partie : ", { tag: "strong", props: { class: "waiting__code" }, children: [game.code] }],
      },
      this.renderInvite(canLaunch),
      { tag: "p", props: { id: "waiting-room-advice", class: "waiting__advice" }, children: [waitingAdvice(game)] },
      {
        // Relié au conseil juste au-dessus : il dit pourquoi le bouton est inactif.
        // aria-disabled plutôt que disabled : le bouton garde le focus clavier.
        tag: "button",
        props: {
          type: "button",
          class: `button button--lg waiting__button waiting__start ${canLaunch ? "button--primary" : "button--outline"}`,
          "aria-describedby": "waiting-room-advice",
          "aria-disabled": !canLaunch || isStarting,
          hidden: !isHost(game),
          onClick: this.start,
        },
        children: [isStarting ? "Lancement…" : "Lancer la partie"],
      },
      {
        tag: "p",
        props: { class: "waiting__message" },
        children: [messageText(message, game.version, reconnections)],
      },
    ];
  }

  render() {
    const { game, isWaiting } = this.state;
    // Dernier moment pour le savoir : un élément caché perd le focus.
    this.hadFocus = Boolean(this.panel?.contains(document.activeElement));
    return {
      tag: "section",
      props: {
        id: "waiting-room", class: "waiting", "aria-labelledby": "waiting-title", hidden: !isWaiting,
        ref: (element) => { this.panel = element; },
      },
      children: game ? this.renderContent() : [],
    };
  }
}
