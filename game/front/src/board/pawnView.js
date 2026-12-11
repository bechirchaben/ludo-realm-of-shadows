// Structure d'un pion pour le moteur generateStructure du framework JS.
//
// Le pion est décoratif pour les lecteurs d'écran (aria-hidden) : son nom est
// porté par la case (ou l'emplacement) qui le contient, seul élément
// atteignable au clavier. À l'écran, trois indices le distinguent sans la
// couleur : le motif de son anneau (camp), son pictogramme (personnage) et son
// infobulle (nom complet, au survol ou au focus).

/**
 * @param {{characterId: string, campId: string, pawnName: string}} pawn
 * @returns {object} structure {tag, props, children}
 */
export function pawnStructure({ characterId, campId, pawnName }) {
  return {
    tag: "span",
    props: { class: "pawn", dataCamp: campId, "aria-hidden": "true" },
    children: [
      // Le pictogramme SVG est posé ensuite par mountIcons (board/icons.js).
      { tag: "span", props: { class: "pawn__icon", dataIcon: characterId } },
      { tag: "span", props: { class: "pawn__tooltip" }, children: [pawnName] },
    ],
  };
}
