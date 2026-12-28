// « Quitter la partie » : le bouton en bas à droite et sa fenêtre de
// confirmation. Ils ne sont pas au même endroit de la page : deux demandes du store
// les relient, « ouvrir » et « rendre le focus ». La partie continue derrière la
// fenêtre, dont la phrase suit l'état du serveur.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { actionErrorMessage } from "../api/apiErrors.js";

export class LeaveButton extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : focus
    onOpen: "function",
  };

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ focus }) => ({ focus }));
  }

  didUpdate(oldProps, oldState) {
    const { focus } = this.state;
    if (focus !== oldState.focus && focus.on === "leave") this.button.focus();
  }

  render() {
    return {
      tag: "button",
      props: {
        id: "leave-game", type: "button", class: "button button--outline app__leave", "aria-haspopup": "dialog",
        onClick: this.props.onOpen,
        ref: (element) => { this.button = element; },
      },
      children: ["Quitter la partie"],
    };
  }
}

/**
 * Élément <dialog> du navigateur : il enferme la navigation au clavier, ferme avec
 * Échap et assombrit le reste de la page. Lui seul sait s'il est ouvert : une
 * copie dans le store serait fausse un instant, jusqu'à son événement close.
 */
export class LeaveDialog extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : leaveRequest, leaveText et reconnections
    onClosed: "function", // fenêtre refermée sans quitter
    onLeave: "function", // demande au serveur ; lève une erreur en cas d'échec
  };

  constructor(props) {
    super(props);
    // isSending : null tant que rien n'a été envoyé, puis true ou false.
    this.state = { error: null, isSending: null };
    followStore(this, props.store, ({ leaveRequest, leaveText, reconnections }) =>
      ({ leaveRequest, leaveText, reconnections }));
  }

  didUpdate(oldProps, oldState) {
    const { leaveRequest, reconnections } = this.state;
    // Le serveur répond de nouveau : le message de panne ne vaut plus.
    if (reconnections !== oldState.reconnections) this.setState({ error: null });
    if (leaveRequest !== oldState.leaveRequest) this.open();
  }

  open() {
    this.setState({ error: null });
    if (!this.dialog.open) this.dialog.showModal();
    this.cancelButton.focus(); // le choix sans conséquence d'abord
  }

  confirm = async () => {
    if (this.state.isSending) return;
    this.setState({ error: null, isSending: true });
    try {
      await this.props.onLeave();
      this.setState({ isSending: false });
    } catch (error) {
      if (this.signal.aborted) return;
      // La fenêtre reste ouverte, ou se rouvre : on peut réessayer.
      if (!this.dialog.open) this.dialog.showModal();
      this.setState({ error: actionErrorMessage(error), isSending: false });
    }
  };

  cancel = () => {
    if (!this.state.isSending) this.dialog.close();
  };

  /** Échap vaut « Non », mais la demande déjà partie ne s'annule plus. */
  handleCancel = (event) => {
    if (this.state.isSending) event.preventDefault();
  };

  /** Après « Non » comme après Échap. */
  handleClose = () => {
    if (!this.dialog.open) this.props.onClosed(); // sinon : déjà rouverte
  };

  render() {
    const { leaveText, error, isSending } = this.state;
    return {
      tag: "dialog",
      props: {
        id: "leave-dialog", class: "confirm-dialog", role: "alertdialog",
        "aria-labelledby": "leave-dialog-title", "aria-describedby": "leave-dialog-text",
        "aria-busy": isSending,
        onCancel: this.handleCancel,
        onClose: this.handleClose,
        ref: (element) => { this.dialog = element; },
      },
      children: [
        {
          tag: "h2",
          props: { id: "leave-dialog-title", class: "confirm-dialog__title" },
          children: ["Voulez-vous vraiment quitter la partie ?"],
        },
        // Régions lues par les lecteurs d'écran : pendant que la fenêtre est
        // ouverte, celles du reste de la page ne le sont pas.
        {
          tag: "p",
          props: { id: "leave-dialog-text", class: "confirm-dialog__text", "aria-live": "polite" },
          children: [leaveText],
        },
        { tag: "p", props: { class: "confirm-dialog__error", role: "alert" }, children: [error] },
        {
          // aria-disabled plutôt que disabled : les boutons gardent le focus clavier.
          tag: "div",
          props: { class: "confirm-dialog__actions" },
          children: [
            {
              tag: "button",
              props: {
                type: "button", class: "button button--outline confirm-dialog__confirm",
                "aria-disabled": isSending, onClick: this.confirm,
              },
              children: ["Oui"],
            },
            {
              tag: "button",
              props: {
                type: "button", class: "button button--primary confirm-dialog__cancel",
                "aria-disabled": isSending, onClick: this.cancel,
                ref: (element) => { this.cancelButton = element; },
              },
              children: ["Non"],
            },
          ],
        },
      ],
    };
  }
}
