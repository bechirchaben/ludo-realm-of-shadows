// Bandeau « La nuit tombe » / « Le jour se lève », posé sur le haut du plateau quand le
// serveur annonce le passage (`phaseChanged`, demande `phaseNews` du store). Il se ferme
// seul après PHASE_BANNER_MS, ou avec son bouton « Fermer ». Ce n'est pas une fenêtre :
// il ne prend pas le focus et ne bloque rien (fenêtre d'attaque, minuteur, plateau).
// Pas de région aria-live : la phrase est déjà dans le journal et dite par l'annonceur.
// Style : components/_phase-banner.scss (sombre la nuit, clair le jour, quel que soit le thème).

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { Icon } from "../board/icons.js";
import { PHASE_BANNER_MS } from "../config/constants.js";
import { phaseStory, phaseTitle } from "./nightMessages.js";

export class PhaseBanner extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : phaseNews, et focus (demandé si le bouton l'avait)
  };

  constructor(props) {
    super(props);
    this.state = { closed: null }; // dernière demande fermée
    followStore(this, props.store, ({ phaseNews }) => ({ phaseNews }));
  }

  didUpdate(oldProps, oldState) {
    const { phaseNews } = this.state;
    if (phaseNews === oldState.phaseNews || !phaseNews) return;
    this.cancelTimer?.();
    this.cancelTimer = this.after(PHASE_BANNER_MS, this.close);
  }

  /** Fermé : si le bouton avait le focus, il va au titre du panneau du tour. */
  close = () => {
    this.cancelTimer?.();
    if (this.element?.contains(document.activeElement)) this.props.store.setState({ focus: { on: "turn" } });
    this.setState({ closed: this.state.phaseNews });
  };

  render() {
    const { phaseNews, closed } = this.state;
    if (!phaseNews || phaseNews === closed) return null;
    const { phase } = phaseNews;
    const title = phaseTitle(phase);
    return {
      tag: "div",
      props: {
        class: `phase-banner phase-banner--${phase}`,
        role: "group",
        "aria-labelledby": "phase-banner-title",
        ref: (element) => { this.element = element; },
      },
      children: [
        {
          tag: "span",
          props: { class: "phase-banner__icon", "aria-hidden": "true" },
          children: [{ tag: Icon, props: { name: phase === "night" ? "moon" : "sun" } }],
        },
        {
          tag: "p",
          props: { class: "phase-banner__text" },
          children: [
            { tag: "strong", props: { id: "phase-banner-title", class: "phase-banner__title" }, children: [title] },
            { tag: "span", props: { class: "phase-banner__story" }, children: [phaseStory(phase)] },
          ],
        },
        {
          tag: "button",
          props: { type: "button", class: "phase-banner__close", "aria-label": `Fermer\u00a0: ${title}`, onClick: this.close },
          children: ["Fermer"],
        },
      ],
    };
  }
}
