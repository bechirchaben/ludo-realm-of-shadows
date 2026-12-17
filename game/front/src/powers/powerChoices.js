// Pouvoirs proposés avant le lancer (docs/api.md : `turn.powers`), dans le panneau
// « Dé », juste après le bouton « Lancer le dé » : un bouton par cible. Le joueur
// peut aussi les ignorer et lancer. Chaque clic demande, le serveur décide. Le
// survol ou le focus d'un bouton montre sur le plateau où arrivent les personnages.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { ChoiceButton } from "../dice/choiceButton.js";

const TITLE_ID = "power-choices-title";
const TITLE = "Avant de lancer, un pouvoir au choix (un seul par tour)\u00a0:";

export class PowerChoices extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : controls.powers et controls.isBusy
    onUse: "function", // (nom du bouton, voir powers/powerOptions.js)
    onPreview: "function", // (nom du bouton survolé ou qui a le focus, ou null)
    onFocusLost: "function", // le bouton qui avait le focus a disparu, et il n'en reste aucun
  };

  previewed = null; // dernier nom donné à onPreview

  hadFocus = false; // un de ces boutons avait le focus au dernier rendu

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ controls }) => ({ powers: controls.powers, isBusy: controls.isBusy }));
  }

  didUpdate(oldProps, oldState) {
    if (this.state.powers === oldState.powers) return;
    this.refreshPreview();
    this.moveFocus();
  }

  preview(key) {
    this.previewed = key;
    this.props.onPreview(key);
  }

  /** L'aperçu est effacé à chaque changement des commandes : il revient si le bouton est encore là. */
  refreshPreview() {
    if (this.previewed === null) return;
    const isOffered = this.state.powers.some(({ key }) => key === this.previewed);
    this.preview(isOffered ? this.previewed : null);
  }

  /**
   * Un bouton qui avait le focus a disparu (pouvoir utilisé, tour fini) : le focus
   * va au premier bouton restant, sinon au panneau (bouton « Lancer le dé »).
   */
  moveFocus() {
    if (!this.hadFocus || this.list.contains(document.activeElement)) return;
    const [first] = this.state.powers;
    if (first) this.list.querySelector(`[data-key="${first.key}"]`)?.focus();
    else this.props.onFocusLost();
  }

  renderPower = ({ key, campId, characterId, text }) => ({
    tag: ChoiceButton,
    key,
    props: {
      data: { dataKey: key },
      campId,
      characterId,
      text,
      isBusy: this.state.isBusy,
      onChoose: () => this.props.onUse(key),
      onPreview: (isShown) => this.preview(isShown ? key : null),
    },
  });

  render() {
    const { powers } = this.state;
    // Dernier moment pour le savoir : un élément retiré perd le focus.
    this.hadFocus = Boolean(this.list?.contains(document.activeElement));
    return {
      tag: "div",
      props: {
        class: "power-choices dice-panel__powers",
        role: "group",
        "aria-labelledby": TITLE_ID,
        hidden: powers.length === 0,
        ref: (element) => { this.list = element; },
      },
      children: [
        { tag: "p", props: { id: TITLE_ID, class: "power-choices__title" }, children: [TITLE] },
        ...powers.map(this.renderPower),
      ],
    };
  }
}
