// Panneau « Dé » : le dé, le bouton « Lancer le dé », le choix du personnage à
// jouer et le dernier lancer. Les commandes ne sont actives que si le serveur
// les attend de ce joueur ; chaque clic demande, le serveur décide.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { Icon } from "../board/icons.js";
import { findPlayer } from "../game/gameState.js";
import { messageText } from "../ui/panelMessage.js";
import { Dice } from "./diceView.js";
import { lastRollText } from "./rollResponse.js";

/** Phrase du dernier lancer d'une partie (null : pas encore reçue). */
function lastRollOf(game) {
  const player = game?.lastRoll && findPlayer(game, game.lastRoll.playerId);
  return player
    ? lastRollText(game.lastRoll, { name: player.name, isYou: player.id === game.you })
    : lastRollText(null, null);
}

export class DicePanel extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, controls, focus et reconnections
    onRoll: "function",
    onPlay: "function", // (numéro du personnage)
    onPreview: "function", // (personnage survolé ou qui a le focus, ou null)
    onGameOver: "function", // la partie finit alors que le focus était ici
  };

  previewed = null; // dernier personnage donné à onPreview

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ game, controls, focus, reconnections }) =>
      ({ game, controls, focus, reconnections }));
  }

  didUpdate(oldProps, oldState) {
    const { game, controls, focus } = this.state;
    if (game?.status === "finished") {
      if (this.hadChoiceFocus || this.hadButtonFocus) this.props.onGameOver();
    } else if (controls.choices !== oldState.controls.choices) {
      this.moveFocus();
    }
    if (controls.choices !== oldState.controls.choices) this.refreshPreview();
    if (focus === oldState.focus) return;
    if (focus.on === "dice") this.button.focus();
    if (focus.on === "choice") this.focusChoice(focus.pawn);
  }

  hasChoiceFocus = () => Boolean(this.choiceList?.contains(document.activeElement));

  focusChoice(pawn) {
    this.choiceList.querySelector(`[data-pawn="${pawn}"]`)?.focus();
  }

  /**
   * Les choix ont changé. On ne déplace le focus que s'il était déjà dans ce
   * panneau : du bouton du dé vers le premier choix, puis d'un choix disparu vers
   * le bouton. Un choix toujours proposé garde le focus tout seul, grâce à sa key.
   */
  moveFocus() {
    const [first] = this.state.controls.choices;
    if (first && (this.hadButtonFocus || (this.hadChoiceFocus && !this.hasChoiceFocus()))) {
      this.focusChoice(first.pawn);
    } else if (!first && this.hadChoiceFocus) this.button.focus();
  }

  preview(pawn) {
    this.previewed = pawn;
    this.props.onPreview(pawn);
  }

  /** L'aperçu est effacé pendant un envoi : il revient si le choix est encore là. */
  refreshPreview() {
    const isOffered = this.state.controls.choices.some(({ pawn }) => pawn === this.previewed);
    this.preview(isOffered ? this.previewed : null);
  }

  /** aria-disabled plutôt que disabled : le bouton garde le focus clavier. */
  renderChoice = ({ pawn, campId, characterId, text }) => ({
    tag: "button",
    key: pawn,
    props: {
      type: "button",
      class: "choice",
      dataPawn: String(pawn),
      dataCamp: campId,
      "aria-disabled": this.state.controls.isBusy ? "true" : null,
      onClick: () => this.props.onPlay(pawn),
      onPointerEnter: () => this.preview(pawn),
      onPointerLeave: () => this.preview(null),
      onFocus: () => this.preview(pawn),
      onBlur: () => this.preview(null),
    },
    children: [
      {
        tag: "span",
        props: { class: "choice__icon", dataIcon: characterId, "aria-hidden": "true" },
        children: [{ tag: Icon, props: { name: characterId } }],
      },
      { tag: "span", props: { class: "choice__text" }, children: [text] },
    ],
  });

  render() {
    const { game, controls, reconnections } = this.state;
    const { canRoll, choices, message, version } = controls;
    // Dernier moment pour le savoir : un élément retiré ou caché perd le focus.
    this.hadChoiceFocus = this.hasChoiceFocus();
    this.hadButtonFocus = document.activeElement === this.button;
    return {
      tag: "section",
      props: {
        id: "dice-panel", class: "dice-panel", "aria-labelledby": "dice-title",
        hidden: !game || game.status === "waiting",
      },
      children: [
        { tag: "h2", props: { id: "dice-title", class: "dice-panel__title" }, children: ["Dé"] },
        { tag: Dice, props: { store: this.props.store } },
        {
          tag: "button",
          props: {
            type: "button",
            class: "button button--primary dice-panel__button",
            "aria-disabled": !canRoll,
            hidden: game?.status === "finished",
            onClick: () => canRoll && this.props.onRoll(),
            ref: (element) => { this.button = element; },
          },
          children: ["Lancer le dé"],
        },
        // Dernier lancer, visible par tous. Pas de région aria-live : l'annonceur
        // de l'écran lit déjà les lancers (pas de double lecture).
        { tag: "p", props: { class: "dice-panel__result" }, children: [lastRollOf(game)] },
        {
          tag: "div",
          props: {
            class: "dice-panel__choices", role: "group", "aria-label": "Personnages à jouer",
            ref: (element) => { this.choiceList = element; },
          },
          children: choices.map(this.renderChoice),
        },
        {
          tag: "p",
          props: { class: "dice-panel__message" },
          children: [messageText(message, version, reconnections)],
        },
      ],
    };
  }
}
