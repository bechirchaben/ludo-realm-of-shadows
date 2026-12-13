// Camp qui joue : allume son écurie et son chemin de finition sur le plateau,
// et change le nom écrit sur l'écurie (un indice de plus que la couleur).
// L'éclat et sa pulsation sont dans le Sass (components/_active-camp.scss).
//
// Rien pour les lecteurs d'écran ici : le nom écrit leur est masqué, et le tour
// est déjà annoncé par game/gameView.js.

import { CAMPS } from "../config/constants.js";

const ACTIVE_BASE_CLASS = "camp-base--active";
const ACTIVE_CELL_CLASS = "board__cell--active";
const MY_TURN_TEXT = "À vous !";

/** @param {HTMLElement} board */
export function createActiveCamp(board) {
  const parts = CAMPS.map(({ id, label }) => {
    const base = board.querySelector(`.camp-base[data-camp="${id}"]`);
    return {
      id,
      label,
      base,
      name: base.querySelector(".camp-base__name"),
      cells: [...board.querySelectorAll(`.board__cell--home[data-camp="${id}"]`)],
    };
  });

  return {
    /**
     * Allume un camp et éteint les autres. Si le même joueur rejoue (après un
     * 6), rien ne change : la pulsation ne recommence pas.
     * @param {string|null} campId null : aucun tour en cours, tout est éteint
     * @param {boolean} isMine vrai si c'est le camp du joueur de cette fenêtre
     */
    show(campId, isMine) {
      for (const { id, label, base, name, cells } of parts) {
        const isActive = id === campId;
        const activeText = isMine ? MY_TURN_TEXT : `${label} joue`;
        base.classList.toggle(ACTIVE_BASE_CLASS, isActive);
        cells.forEach((cell) => cell.classList.toggle(ACTIVE_CELL_CLASS, isActive));
        name.textContent = isActive ? activeText : label;
      }
    },
  };
}
