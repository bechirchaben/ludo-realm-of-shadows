// Structure d'un personnage pour le moteur generateStructure du framework JS.
//
// Le personnage est décoratif pour les lecteurs d'écran : son nom est porté
// par l'arrêt du plateau qui le contient, seul élément atteignable au clavier.
// À l'écran, trois indices le distinguent sans la couleur : le motif de son
// anneau (camp), son pictogramme (personnage) et l'infobulle de la case.

/**
 * @param {{characterId: string, campId: string}} pawn
 * @returns {object} structure {tag, props, children}
 */
export function pawnStructure({ characterId, campId }) {
  return {
    tag: "span",
    props: { class: "pawn", dataCamp: campId, "aria-hidden": "true" },
    children: [
      // Le pictogramme SVG est posé ensuite par mountIcons (board/icons.js).
      { tag: "span", props: { class: "pawn__icon", dataIcon: characterId } },
    ],
  };
}
