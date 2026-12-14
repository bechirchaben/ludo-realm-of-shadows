// Écran d'accueil : créer une partie, ou rejoindre celle d'un ami par son code.

import { Component } from "../../../../framework-js/src/framework.js";
import { createGame, joinGame } from "../api/apiClient.js";
import { MAX_PLAYERS, MIN_PLAYERS } from "../config/constants.js";
import { AppHeader, setPageTitle } from "../ui/appHeader.js";
import { EntryForm } from "./entryForm.js";

const INTRO = `Un Ludo en ligne de ${MIN_PLAYERS} à ${MAX_PLAYERS} joueurs : créez une partie et envoyez `
  + "son code à vos amis, ou rejoignez la leur.";

export class HomeScreen extends Component {
  static propTypes = {
    code: "string", // code du lien d'invitation, ou texte vide
    notice: { type: ["string", "null"] }, // message à montrer (partie quittée, perdue…)
    onEnter: "function", // reçoit l'entrée en partie : { token, playerId, game, events }
    onShown: "function", // l'écran est affiché
  };

  didMount() {
    setPageTitle("Accueil");
    if (this.props.notice) this.notice.focus();
    this.props.onShown();
  }

  /** tabindex -1 : le message peut recevoir le focus, sans être sur le trajet de Tab. */
  renderNotice() {
    const { notice } = this.props;
    const ref = (element) => {
      this.notice = element;
    };
    return { tag: "p", props: { class: "home__notice", tabindex: "-1", hidden: !notice, ref }, children: [notice] };
  }

  renderForms() {
    const { code, onEnter } = this.props;
    return {
      tag: "div",
      props: { class: "home__forms" },
      children: [
        {
          tag: EntryForm,
          props: {
            id: "create-game",
            title: "Créer une partie",
            submitText: "Créer la partie",
            initialValues: { name: "" },
            submit: ({ name }, signal) => createGame(name, signal),
            onSuccess: onEnter,
          },
        },
        {
          tag: EntryForm,
          props: {
            id: "join-game",
            title: "Rejoindre une partie",
            submitText: "Rejoindre la partie",
            initialValues: { code, name: "" },
            focusedField: code ? "name" : null, // code déjà rempli : reste le pseudo
            submit: (values, signal) => joinGame(values.code, values.name, signal),
            onSuccess: onEnter,
          },
        },
      ],
    };
  }

  render() {
    return {
      tag: "div",
      props: { class: "app" },
      children: [
        { tag: AppHeader },
        {
          tag: "main",
          props: { class: "home" },
          children: [
            this.renderNotice(),
            { tag: "p", props: { class: "home__intro" }, children: [INTRO] },
            this.renderForms(),
          ],
        },
      ],
    };
  }
}
