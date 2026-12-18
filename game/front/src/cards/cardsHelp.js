// Aide repliable « Les cartes Jour » : toutes les cartes du jeu (cards/cardList.js),
// avec leur image, leur sorte et leur description complète, puis les règles de la
// pioche. Même présentation que l'aide sur les héros (components/_traits.scss).

import { Icon } from "../board/icons.js";
import { HAND_MAX } from "../config/constants.js";
import { CARDS, CARD_KINDS } from "./cardList.js";

const NOTE = "Vous piochez une carte au début de chaque tour, et une de plus quand un de vos "
  + `héros capture en se déplaçant. ${HAND_MAX}\u00a0cartes au plus en main. Avant votre lancer, vous pouvez `
  + "jouer une carte par tour, en plus du pouvoir du tour. Les adversaires voient seulement combien "
  + "vous avez de cartes.";

const TRAPS_NOTE = "Pièges\u00a0: choisissez la case sur le plateau. Un piège ne frappe qu'un adversaire "
  + "qui s'arrête pile dessus avec le dé (pas en passant, ni repoussé, ni par un Échange), puis il "
  + "disparaît. Le Voleur ne les déclenche pas. Si un adversaire a déjà caché un piège sur la case, "
  + "la pose est refusée\u00a0: choisissez-en une autre.";

/** Une carte : petite image, nom et sorte en gras, description. */
const line = (card) => ({
  tag: "li",
  key: card.id,
  props: { class: "traits__line" },
  children: [
    {
      tag: "span",
      props: { class: `traits__picture traits__picture--card traits__picture--${card.kind}`, "aria-hidden": "true" },
      children: [{ tag: Icon, props: { name: card.id } }],
    },
    {
      tag: "p",
      props: { class: "traits__text" },
      children: [{ tag: "strong", children: [`${card.name} (${CARD_KINDS[card.kind].toLowerCase()})`] }, `\u00a0: ${card.text}`],
    },
  ],
});

/** Composant. Fermé au départ, comme l'aide sur les héros. */
export function CardsHelp() {
  return {
    tag: "details",
    props: { id: "cards-help", class: "traits" },
    children: [
      { tag: "summary", props: { class: "traits__title" }, children: ["Les cartes Jour"] },
      { tag: "ul", props: { class: "traits__list" }, children: CARDS.map(line) },
      { tag: "p", props: { class: "traits__text traits__note" }, children: [NOTE] },
      { tag: "p", props: { class: "traits__text traits__note" }, children: [TRAPS_NOTE] },
    ],
  };
}
