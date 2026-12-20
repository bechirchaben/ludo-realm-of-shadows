// Fenêtre du Vol à la main pleine (docs/api.md, règle 39) : la carte volée attend mon
// choix avant le lancer. Elle montre la carte volée et mes 4 cartes : « Jeter la carte
// volée » (`drop` null), ou, sous chacune de mes cartes, « Garder la carte volée et jeter
// celle-ci » (`drop` : son indice). Mon minuteur continue : le temps restant est affiché,
// et s'il finit, le serveur jette la carte volée.
//
// <dialog> ouvert par showModal() : le reste de la page est inerte, le clavier reste dans
// la fenêtre. Rien ne se choisit par erreur : le focus arrive sur le titre (Entrée n'y fait
// rien) et Échap ne ferme pas la fenêtre (si le navigateur la ferme quand même, elle se
// rouvre tant que le choix attend). Elle se ferme quand le serveur a reçu le choix, ou
// quand le tour passe ; le focus va alors au bouton du dé.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { cardFaceParts, cardOf } from "../cards/cardFace.js";
import { isMyTurn } from "../game/gameState.js";
import { lowTimeText } from "../turn/countdown.js";
import { TurnTimer } from "../turn/turnTimer.js";
import { messageText } from "../ui/panelMessage.js";
import {
  DROP_STOLEN, dropLabel, KEEP_BUTTON, KEEP_TITLE, keepLabel, STEAL_INTRO, STEAL_TITLE,
} from "./stealMessages.js";

/** Une carte, comme dans la main, sans bouton : sa face seulement. */
const cardView = (id, prefix) => {
  const card = cardOf(id);
  return { tag: "div", props: { class: `day-card day-card--${card.kind} steal-dialog__card` }, children: cardFaceParts(card, prefix) };
};

export class StealDialog extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game et controls (steal, isBusy, message)
    onChoose: "function", // (drop : null ou indice d'une carte de ma main)
    onDone: "function", // choix reçu ou tour passé : le focus retourne au dé
  };

  state = { lowText: null };

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ game, controls, reconnections }) => ({
      game, steal: controls.steal, isBusy: controls.isBusy,
      message: messageText(controls.message, controls.version, reconnections),
    }));
  }

  didMount() {
    this.sync();
  }

  didUpdate() {
    this.sync();
  }

  /** La fenêtre suit le choix qui attend : ouverte tant qu'il y en a un. */
  sync() {
    const isWaiting = this.state.steal !== null;
    if (isWaiting && !this.dialog.open) {
      this.dialog.showModal();
      this.title.focus();
    } else if (!isWaiting && this.dialog.open) {
      this.dialog.close();
      this.setState({ lowText: null });
      this.props.onDone();
    }
  }

  /** Échap : rien ne se choisit, la fenêtre reste. */
  handleCancel = (event) => event.preventDefault();

  /** Fermée par le navigateur alors que le choix attend : elle revient. */
  handleClose = () => {
    if (this.state.steal !== null) this.sync();
  };

  choose(drop) {
    if (!this.state.isBusy) this.props.onChoose(drop);
  }

  /** Bouton d'un choix ; occupé pendant l'envoi. */
  button(text, label, className, drop) {
    return {
      tag: "button",
      props: {
        type: "button",
        class: `button ${className}`,
        "aria-label": label,
        "aria-disabled": this.state.isBusy ? "true" : null,
        onClick: () => this.choose(drop),
      },
      children: [text],
    };
  }

  renderHand(stolen) {
    return this.state.game.hand.map((id, index) => ({
      tag: "li",
      key: `${id}:${index}`,
      props: { class: "steal-dialog__mine" },
      children: [
        cardView(id, `steal-hand-${index}`),
        this.button(KEEP_BUTTON, keepLabel(stolen, id), "steal-dialog__keep", index),
      ],
    }));
  }

  render() {
    const { steal, game, lowText, message } = this.state;
    const stolen = steal?.card ?? null;
    const hasTurn = stolen !== null && Boolean(game) && isMyTurn(game);
    return {
      tag: "dialog",
      props: {
        id: "steal-dialog",
        class: "steal-dialog",
        "aria-labelledby": "steal-dialog-title",
        "aria-describedby": "steal-dialog-intro",
        onCancel: this.handleCancel,
        onClose: this.handleClose,
        ref: (element) => { this.dialog = element; },
      },
      children: [
        {
          tag: "h2",
          props: { id: "steal-dialog-title", class: "steal-dialog__title", tabindex: "-1", ref: (element) => { this.title = element; } },
          children: [STEAL_TITLE],
        },
        { tag: "p", props: { id: "steal-dialog-intro", class: "steal-dialog__intro" }, children: [STEAL_INTRO] },
        // Le temps restant tout de suite sous l'intro : visible sans faire défiler.
        {
          tag: "div",
          props: { class: "steal-dialog__timer", hidden: !hasTurn },
          children: [
            { tag: "p", props: { class: "steal-dialog__turn" }, children: ["Temps restant pour choisir\u00a0:"] },
            // Monté seulement pendant le choix : sa minuterie s'arrête avec lui.
            hasTurn && {
              tag: TurnTimer,
              props: { store: this.props.store, onLow: (seconds) => this.setState({ lowText: lowTimeText(seconds) }) },
            },
          ],
        },
        stolen && {
          tag: "div",
          props: { class: "steal-dialog__stolen" },
          children: [
            cardView(stolen, "steal-stolen"),
            this.button(DROP_STOLEN, dropLabel(stolen), "button--primary steal-dialog__drop", null),
          ],
        },
        stolen && { tag: "h3", props: { class: "steal-dialog__subtitle" }, children: [KEEP_TITLE] },
        stolen && { tag: "ul", props: { class: "steal-dialog__hand" }, children: this.renderHand(stolen) },
        // role alert : pendant showModal(), l'annonceur de la page est inerte ; ce paragraphe
        // ne contient du texte qu'en cas d'erreur (refus du serveur, réseau).
        { tag: "p", props: { class: "steal-dialog__message", role: "alert" }, children: [message] },
        // Seule région lue pendant que la fenêtre est ouverte : l'alerte du minuteur.
        { tag: "p", props: { class: "visually-hidden", "aria-live": "polite" }, children: [lowText] },
      ],
    };
  }
}
