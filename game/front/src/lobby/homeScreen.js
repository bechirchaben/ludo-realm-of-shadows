// Écran d'accueil : créer une partie, ou rejoindre celle d'un ami par son code.

import generateStructure from "../../../../framework-js/src/core/generateStructure.js";
import { createGame, joinGame } from "../api/apiClient.js";
import { setPageTitle } from "../ui/appHeader.js";
import { setupEntryForm } from "./entryForm.js";
import { FORM_IDS, homeStructure } from "./homeView.js";

/**
 * @param {HTMLElement} root
 * @param {{
 *   code: string, notice: string|null, takesFocus: boolean,
 *   onEnter: (entry: {token: string, playerId: number, game: object, events: object[]}) => void
 * }} options code : déjà lu dans l'adresse ; notice : message à montrer ;
 *   takesFocus : on vient d'une partie, le focus est à replacer
 * @returns {() => void} démontage de l'écran
 */
export function mountHomeScreen(root, { code, notice, takesFocus, onEnter }) {
  const app = generateStructure(homeStructure());
  root.replaceChildren(app);
  setPageTitle("Accueil");

  const controller = new AbortController();
  const createForm = app.querySelector(`#${FORM_IDS.create}`);
  const joinForm = app.querySelector(`#${FORM_IDS.join}`);

  const cleanups = [
    setupEntryForm(createForm, {
      submit: ({ name }) => createGame(name, controller.signal),
      onSuccess: onEnter,
    }),
    setupEntryForm(joinForm, {
      submit: ({ code: joinCode, name }) => joinGame(joinCode, name, controller.signal),
      onSuccess: onEnter,
    }),
    () => controller.abort(),
  ];

  if (code) {
    joinForm.elements.code.value = code;
    joinForm.elements.name.focus();
  }
  if (notice) {
    const message = app.querySelector(".home__notice");
    message.textContent = notice;
    message.hidden = false;
    message.focus();
  } else if (takesFocus) {
    const title = app.querySelector(".app__title");
    title.tabIndex = -1;
    title.focus();
  }

  return function unmount() {
    cleanups.forEach((cleanup) => cleanup());
    app.remove();
  };
}
