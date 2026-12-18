// Choix d'une carte ou d'un pouvoir, ouverts sous la carte ou la tuile du héros :
// le titre (« Lancer maudit : choisissez l'adversaire »), un bouton « Fermer », puis
// un bouton court par choix (« Bob »). Chaque bouton se lit en entier (« Lancer
// maudit : Bob »). Le survol ou le focus d'un choix montre sur le plateau où arrivent
// les personnages ; Échap ferme. Les blocs viennent de cards/cardOptions.js et de
// powers/powerOptions.js, par game/turnControls.js. Chaque clic demande, le serveur décide.

import { Component } from "../../../../framework-js/src/framework.js";

export class ChoiceList extends Component {
  static propTypes = {
    block: "object", // { key, name, title, compact, options: [{ key, text }] }
    isBusy: "boolean", // envoi en cours : les choix ne répondent plus
    onChoose: "function", // (nom du bouton)
    onPreview: "function", // (nom du bouton survolé ou qui a le focus, ou null)
    onClose: "function", // « Fermer » ou Échap
  };

  previewed = null; // dernier nom donné à onPreview

  didMount() {
    // Ouvert au clavier comme à la souris : le focus va au premier choix.
    this.list.querySelector(".choice-list__option")?.focus();
  }

  /** Les commandes changent (l'aperçu est alors effacé) : il revient si le choix est encore là. */
  didUpdate(oldProps) {
    if (this.props.block === oldProps.block || this.previewed === null) return;
    const isStillThere = this.props.block.options.some(({ key }) => key === this.previewed);
    this.preview(isStillThere ? this.previewed : null);
  }

  willUnmount() {
    if (this.previewed !== null) this.props.onPreview(null);
  }

  preview(key) {
    this.previewed = key;
    this.props.onPreview(key);
  }

  handleKeyDown = (event) => {
    if (event.key !== "Escape") return;
    event.stopPropagation();
    this.props.onClose();
  };

  /** Envoi, et aperçu au survol et au focus. */
  option = ({ key, text }) => ({
    tag: "button",
    key,
    props: {
      type: "button",
      class: "choice-list__option",
      // Nom complet : le nom de la carte ou du pouvoir, puis le texte du bouton.
      "aria-label": `${this.props.block.name}\u00a0: ${text}`,
      "aria-disabled": this.props.isBusy ? "true" : null,
      onClick: () => this.props.onChoose(key),
      onPointerEnter: () => this.preview(key),
      onPointerLeave: () => this.preview(null),
      onFocus: () => this.preview(key),
      onBlur: () => this.preview(null),
    },
    children: [text],
  });

  render() {
    const { block, onClose } = this.props;
    const titleId = `choice-list-${block.key}`;
    return {
      tag: "div",
      props: {
        id: `choices-${block.key}`,
        class: "choice-list",
        role: "group",
        "aria-labelledby": titleId,
        onKeyDown: this.handleKeyDown,
        ref: (element) => { this.list = element; },
      },
      children: [
        {
          tag: "div",
          props: { class: "choice-list__header" },
          children: [
            { tag: "p", props: { id: titleId, class: "choice-list__title" }, children: [block.title] },
            {
              tag: "button",
              props: {
                type: "button",
                class: "choice-list__close",
                // Le mot visible d'abord, puis de quoi il s'agit.
                "aria-label": `Fermer les choix\u00a0: ${block.name}`,
                onClick: onClose,
              },
              children: ["Fermer"],
            },
          ],
        },
        {
          tag: "div",
          props: { class: `choice-list__options${block.compact ? " choice-list__options--compact" : ""}` },
          children: block.options.map(this.option),
        },
      ],
    };
  }
}
