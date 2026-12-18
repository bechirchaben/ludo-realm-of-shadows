// Pose d'un piège, sous sa carte dans la main : la consigne (« Fosse piégée : choisissez
// la case du piège sur le plateau (Échap pour annuler) »), le refus éventuel du serveur
// (« Un piège est déjà caché sur cette case… ») et un bouton « Annuler ». La case se
// choisit sur le plateau (board/board.js), à la souris ou au clavier ; Échap annule où
// que soit le focus. Le serveur décide : rien n'est envoyé ici.
// Styles : components/_trap-prompt.scss.

import { Component } from "../../../../framework-js/src/framework.js";
import { trapPromptText } from "./trapMessages.js";

export class TrapPrompt extends Component {
  static propTypes = {
    card: "string", // carte piège en cours de pose
    name: "string", // son nom affiché
    message: { type: ["string", "null"] }, // refus du serveur à afficher, ou null
    onCancel: "function", // « Annuler » ou Échap
  };

  didMount() {
    // Échap annule même si le focus est sur le plateau. Sauf s'il sert déjà ailleurs :
    // fermer une fenêtre ouverte (« Quitter »…) ou une infobulle du plateau, qui le marque
    // (board/board.js). L'écouteur part avec le bloc.
    document.addEventListener("keydown", (event) => {
      if (event.key !== "Escape" || event.defaultPrevented || document.querySelector("dialog[open]")) return;
      this.props.onCancel();
    }, { signal: this.signal });
  }

  render() {
    const { card, name, message, onCancel } = this.props;
    const textId = `trap-prompt-${card}`;
    return {
      tag: "div",
      props: { id: `choices-${card}`, class: "trap-prompt", role: "group", "aria-labelledby": textId },
      children: [
        { tag: "p", props: { id: textId, class: "trap-prompt__text" }, children: [trapPromptText(name)] },
        // Refus : en toutes lettres et en gras (jamais la couleur seule).
        message && { tag: "p", props: { class: "trap-prompt__refusal" }, children: [message] },
        {
          tag: "button",
          props: {
            type: "button",
            class: "trap-prompt__cancel",
            "aria-label": `Annuler la pose\u00a0: ${name}`,
            onClick: onCancel,
          },
          children: ["Annuler"],
        },
      ],
    };
  }
}
