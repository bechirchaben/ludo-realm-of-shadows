// Structure de la page (en-tête, plateau, aide, panneau du dé, région
// d'annonces) pour le moteur generateStructure du framework JS.

// Identifiants des éléments que les modules retrouvent après le rendu.
export const IDS = Object.freeze({
  board: "board",
  boardHelp: "board-help",
  boardSelection: "board-selection",
  dicePanel: "dice-panel",
  diceTitle: "dice-title",
  announcer: "announcer",
});

/** Texte de la zone « Case sélectionnée » (label : nom de l'arrêt activé). */
export function selectionText(label) {
  return `Case sélectionnée : ${label}`;
}

/**
 * Ordre de lecture et de tabulation : le plateau, puis le panneau du dé
 * (à droite sur grand écran, dessous sur mobile : même ordre qu'à l'écran).
 * @param {object} board structure du plateau (board/boardView.js)
 * @param {object} dicePanel structure du panneau du dé (dice/diceView.js)
 * @returns {object} structure {tag, props, children}
 */
export function appStructure(board, dicePanel) {
  return {
    tag: "div",
    props: { class: "app" },
    children: [
      {
        tag: "header",
        props: { class: "app__header" },
        children: [
          // Nom du jeu en anglais : lang="en" pour que les lecteurs d'écran
          // le prononcent correctement.
          { tag: "h1", props: { class: "app__title", lang: "en" }, children: ["Ludo: Realm of Shadows"] },
        ],
      },
      {
        tag: "main",
        props: { class: "app__main" },
        children: [
          {
            tag: "div",
            props: { class: "app__board-area" },
            children: [
              board,
              // Zone visible mise à jour à l'activation d'une case. Ce n'est
              // pas une région aria-live : l'annonceur lit déjà le même texte.
              {
                tag: "p",
                props: { id: IDS.boardSelection, class: "app__selection" },
                children: [selectionText("aucune")],
              },
              {
                tag: "p",
                props: { id: IDS.boardHelp, class: "app__help" },
                children: [
                  "Au clavier : Tab pour entrer dans le plateau, flèches pour passer "
                    + "d'une case à l'autre, Entrée ou Espace (ou un clic) pour afficher "
                    + "et entendre son contenu, Échap pour fermer une infobulle.",
                ],
              },
            ],
          },
          { tag: "div", props: { class: "app__side" }, children: [dicePanel] },
        ],
      },
      // Région d'annonces : présente dès le départ (une région ajoutée en même
      // temps que son message n'est pas toujours lue).
      {
        tag: "p",
        props: { id: IDS.announcer, class: "visually-hidden", "aria-live": "polite", "aria-atomic": "true" },
      },
    ],
  };
}
