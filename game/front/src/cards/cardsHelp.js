// Aide repliable « Les cartes Jour » : toutes les cartes du jeu (cards/cardList.js),
// avec leur image, leur sorte et leur description complète, puis les règles de la
// pioche. Même présentation que l'aide sur les héros (components/_traits.scss,
// ui/helpList.js).

import { Icon } from "../board/icons.js";
import { HAND_MAX } from "../config/constants.js";
import { helpDetails, helpList, helpNote } from "../ui/helpList.js";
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
  key: card.id,
  image: {
    tag: "span",
    props: { class: `traits__picture traits__picture--card traits__picture--${card.kind}`, "aria-hidden": "true" },
    children: [{ tag: Icon, props: { name: card.id } }],
  },
  name: `${card.name} (${CARD_KINDS[card.kind].toLowerCase()})`,
  text: card.text,
});

/** Composant. Fermé au départ, comme l'aide sur les héros. */
export function CardsHelp() {
  return helpDetails("cards-help", "Les cartes Jour", [helpList(CARDS.map(line)), helpNote(NOTE), helpNote(TRAPS_NOTE)]);
}
