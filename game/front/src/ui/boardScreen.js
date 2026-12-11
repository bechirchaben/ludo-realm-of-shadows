// Écran du plateau : construit la page avec le moteur du framework JS, puis
// branche les comportements (clavier, infobulles, annonces).
// Retourne une fonction de démontage qui libère tout (écouteurs, minuteries) :
// elle servira quand un routeur remplacera cet écran par un autre.

import generateStructure from "../../../../framework-js/src/core/generateStructure.js";
import { buildBoardGeometry } from "../board/boardGeometry.js";
import { buildBoardModel } from "../board/boardModel.js";
import { boardStructure } from "../board/boardView.js";
import { mountIcons } from "../board/icons.js";
import { setupBoardNavigation } from "../board/boardNavigation.js";
import { setupTooltipDismissal } from "../board/tooltips.js";
import { appStructure, IDS, selectionText } from "./appLayout.js";
import { createAnnouncer } from "./announcer.js";

/**
 * @param {HTMLElement} root conteneur de l'application
 * @returns {() => void} démontage de l'écran
 */
export function mountBoardScreen(root) {
  const model = buildBoardModel(buildBoardGeometry());
  const board = boardStructure(model, { id: IDS.board, describedBy: IDS.boardHelp });
  const app = generateStructure(appStructure(board));
  mountIcons(app);
  root.replaceChildren(app);

  const announcer = createAnnouncer(app.querySelector(`#${IDS.announcer}`));
  const boardElement = app.querySelector(`#${IDS.board}`);
  const selection = app.querySelector(`#${IDS.boardSelection}`);

  // Activation d'une case : son nom, qui décrit aussi son contenu, est affiché
  // sous le plateau et annoncé aux lecteurs d'écran (textContent : jamais de
  // HTML interprété).
  function showStop(stop) {
    const label = stop.getAttribute("aria-label");
    selection.textContent = selectionText(label);
    announcer.announce(label);
  }

  const cleanups = [
    setupBoardNavigation(boardElement, { onActivate: showStop }),
    setupTooltipDismissal(boardElement),
    announcer.dispose,
  ];

  return function unmount() {
    cleanups.forEach((cleanup) => cleanup());
    app.remove();
  };
}
