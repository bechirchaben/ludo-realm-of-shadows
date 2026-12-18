// Face d'une carte Jour, comme une vraie carte : sa sorte en toutes lettres (« Attaque »
// ou « Pour vous »), son image, son nom et son effet en une phrase. Partagée par la
// main (cards/handPanel.js) et la fenêtre des attaques (cards/attackDialog.js).
// Styles : components/_day-card.scss.

import { Icon } from "../board/icons.js";
import { CARD_KINDS, findCard } from "./cardList.js";

/** Carte que l'écran ne connaît pas (ajoutée plus tard au serveur) : son nom d'API, une lune. */
const unknownCard = (id) => ({ id, name: id, kind: "self", short: "Carte inconnue.", icon: "moon" });

/** Carte de cards/cardList.js, avec son pictogramme. */
export function cardOf(id) {
  const card = findCard(id);
  return card ? { ...card, icon: card.id } : unknownCard(id);
}

/**
 * Morceaux de la face, à placer dans l'élément de la carte (bouton ou non) : des
 * <span>, permis dans un bouton. `idPrefix` : identifiants pour aria-describedby.
 * @param {object} card résultat de cardOf
 * @param {string} [idPrefix]
 */
export function cardFaceParts(card, idPrefix) {
  const id = (part) => (idPrefix ? `${idPrefix}-${part}` : null);
  return [
    { tag: "span", props: { class: "day-card__kind" }, children: [CARD_KINDS[card.kind]] },
    {
      tag: "span",
      props: { class: "day-card__art", "aria-hidden": "true" },
      children: [{ tag: Icon, props: { name: card.icon } }],
    },
    { tag: "span", props: { class: "day-card__name" }, children: [card.name] },
    { tag: "span", props: { id: id("text"), class: "day-card__text" }, children: [card.short] },
  ];
}

/** Le dos d'une carte : un croissant de lune sur un fond étoilé (décoratif). */
export const cardBack = (className) => ({
  tag: "span",
  props: { class: `card-back ${className}`, "aria-hidden": "true" },
  children: [{ tag: Icon, props: { name: "moon" } }],
});
