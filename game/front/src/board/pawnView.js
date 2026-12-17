// Composant : un personnage sur le plateau.
//
// Il est décoratif pour les lecteurs d'écran : son nom est porté par la case qui
// le contient, seul élément atteignable au clavier. À l'écran, trois indices le
// distinguent sans la couleur : le motif de son anneau (camp), son pictogramme
// (personnage) et l'infobulle de la case. Protégé par un Mage, il porte en plus un
// petit signe en forme d'étincelle (components/_ward.scss).

import { Icon } from "./icons.js";

/**
 * @param {{pawn: object, elementRef: (element: Element|null) => void}} props
 *   pawn : voir boardState.js, avec `movable`
 */
export function Pawn({ pawn, elementRef }) {
  const classes = ["pawn"];
  if (pawn.movable) classes.push("pawn--movable");
  if (pawn.isMoving) classes.push("pawn--moving");
  return {
    tag: "span",
    props: { class: classes.join(" "), dataCamp: pawn.campId, "aria-hidden": "true", ref: elementRef },
    children: [
      {
        tag: "span",
        props: { class: "pawn__icon", dataIcon: pawn.characterId },
        children: [{ tag: Icon, props: { name: pawn.characterId } }],
      },
      pawn.shielded && { tag: "span", props: { class: "ward" } },
    ],
  };
}
