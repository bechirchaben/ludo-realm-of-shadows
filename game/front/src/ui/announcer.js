// Annonces pour les lecteurs d'écran, dans une région aria-live="polite".

import { ANNOUNCE_DELAY_MS } from "../config/constants.js";

/**
 * @param {HTMLElement} region élément aria-live (déjà présent dans la page)
 * @returns {{announce: (message: string) => void, dispose: () => void}}
 */
export function createAnnouncer(region) {
  let timer = null;
  let pending = [];

  // On vide la région puis on écrit le message après un court délai : sans
  // cela, le même message répété (Entrée deux fois sur la même case) ne
  // serait pas relu. Deux messages demandés presque en même temps sont lus
  // l'un après l'autre. textContent : jamais de HTML interprété.
  function announce(message) {
    clearTimeout(timer);
    pending.push(message);
    region.textContent = "";
    timer = setTimeout(() => {
      region.textContent = pending.join(" ");
      pending = [];
      timer = null;
    }, ANNOUNCE_DELAY_MS);
  }

  function dispose() {
    clearTimeout(timer);
    timer = null;
  }

  return { announce, dispose };
}
