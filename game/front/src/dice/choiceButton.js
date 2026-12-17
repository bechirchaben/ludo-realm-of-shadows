// Bouton d'un choix du panneau « Dé » : un personnage à déplacer ou un pouvoir à
// utiliser. Pictogramme du personnage sur la couleur du camp, puis l'action en
// toutes lettres, qui sert aussi de nom accessible (components/_dice-panel.scss).

import { Icon } from "../board/icons.js";

/**
 * Composant. aria-disabled plutôt que disabled : le bouton garde le focus clavier
 * pendant un envoi.
 * @param {{
 *   data: object,
 *   campId: string,
 *   characterId: string,
 *   text: string,
 *   isBusy: boolean,
 *   onChoose: () => void,
 *   onPreview: (isShown: boolean) => void
 * }} props data : attributs data-* qui retrouvent le bouton, ex. { dataPawn: "1" } ;
 *   onPreview : survol ou focus (vrai), puis leur fin (faux)
 */
export function ChoiceButton({ data, campId, characterId, text, isBusy, onChoose, onPreview }) {
  return {
    tag: "button",
    props: {
      type: "button",
      class: "choice",
      ...data,
      dataCamp: campId,
      "aria-disabled": isBusy ? "true" : null,
      onClick: onChoose,
      onPointerEnter: () => onPreview(true),
      onPointerLeave: () => onPreview(false),
      onFocus: () => onPreview(true),
      onBlur: () => onPreview(false),
    },
    children: [
      {
        tag: "span",
        props: { class: "choice__icon", dataIcon: characterId, "aria-hidden": "true" },
        children: [{ tag: Icon, props: { name: characterId } }],
      },
      { tag: "span", props: { class: "choice__text" }, children: [text] },
    ],
  };
}
