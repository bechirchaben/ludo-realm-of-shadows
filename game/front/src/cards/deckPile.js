// Le Paquet Jour et la défausse, à côté de la main : une pile de dos de cartes avec
// le nombre de cartes, et la défausse, une pile de cartes retournées. Le texte dit
// tout (« Paquet Jour : 6 cartes ») ; les piles dessinées sont décoratives.
// Styles : components/_deck-pile.scss.

import { DECK_LAYERS_MAX } from "../config/constants.js";
import { cardBack } from "./cardFace.js";
import { handCountText } from "./cardMessages.js";

/** Une pile : autant de dos que de cartes, DECK_LAYERS_MAX au plus ; vide : un emplacement en pointillé. */
function pile(count, modifier, ref) {
  const layers = Math.min(count, DECK_LAYERS_MAX);
  return {
    tag: "span",
    props: { class: `deck-pile__stack deck-pile__stack--${modifier}`, dataLayers: String(layers), "aria-hidden": "true", ref },
    children: Array.from({ length: layers }, (_, index) => cardBack(`deck-pile__back deck-pile__back--${index}`)),
  };
}

/** Une pile et sa légende : « Paquet Jour » en gras, puis le nombre de cartes. */
const place = (title, count, modifier, ref) => ({
  tag: "div",
  props: { class: `deck-pile deck-pile--${modifier}` },
  children: [
    pile(count, modifier, ref),
    {
      tag: "p",
      props: { class: "deck-pile__label" },
      children: [{ tag: "strong", children: [title] }, " ", { tag: "span", children: [handCountText(count)] }],
    },
  ],
});

/**
 * Le paquet et la défausse. `deckRef` reçoit la pile du paquet : la carte piochée
 * part de là (cards/handPanel.js).
 * @param {{remaining: number, discarded: number}} deck
 * @param {(element: Element|null) => void} deckRef
 */
export const deckPiles = (deck, deckRef) => ({
  tag: "div",
  props: { class: "deck-piles" },
  children: [
    place("Paquet Jour", deck.remaining, "deck", deckRef),
    place("Défausse", deck.discarded, "discard", null),
  ],
});
