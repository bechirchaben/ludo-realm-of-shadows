// Annonces pour les lecteurs d'écran, dans une région aria-live="polite".

import { ANNOUNCE_DELAY_MS } from "../config/constants.js";

/**
 * @param {HTMLElement} region élément aria-live (déjà présent dans la page)
 * @returns {{announce: (message: string) => void, dispose: () => void}}
 */
export function createAnnouncer(region) {
  let timer = null;

  // On vide la région puis on écrit le message après un court délai : sans
  // cela, le même message répété (Entrée deux fois sur la même case) ne
  // serait pas relu. textContent : jamais de HTML interprété.
  function announce(message) {
    clearTimeout(timer);
    region.textContent = "";
    timer = setTimeout(() => {
      region.textContent = message;
      timer = null;
    }, ANNOUNCE_DELAY_MS);
  }

  function dispose() {
    clearTimeout(timer);
    timer = null;
  }

  return { announce, dispose };
}
