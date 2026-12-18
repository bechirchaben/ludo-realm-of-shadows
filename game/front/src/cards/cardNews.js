// Nouvelles des cartes, tirées des événements joués par game/gameView.js : mes
// pioches (pour l'animation de la main) et les attaques reçues (pour la fenêtre
// « Vous avez été touché ! »). Elles sont écrites dans le store sous forme de
// demandes (game/gameStore.js : drawn, attackNews). Aucun accès à la page : la
// mémoire des attaques passe par `load` et `save`. Vérifié par attackNews.check.js.

import { EMPTY_MEMORY, noteAttacks, readMemory, takeAttacks } from "./attackNews.js";

/**
 * @param {{
 *   store: object,
 *   load: () => string|null,
 *   save: (text: string) => void
 * }} options load / save : mémoire des attaques de cette partie (sessionStorage) ;
 *   ils peuvent lever une erreur (stockage bloqué) : la partie continue sans mémoire
 */
export function createCardNews({ store, load, save }) {
  let memory = null; // lue au premier événement : il faut savoir qui je suis

  /** La mémoire de l'onglet, lue une fois. Stockage bloqué : une mémoire vide. */
  function memoryOf(you) {
    if (memory) return memory;
    try {
      memory = readMemory(load(), you);
    } catch {
      memory = EMPTY_MEMORY;
    }
    return memory;
  }

  function keep(next) {
    if (next === memory) return;
    memory = next;
    try {
      save(JSON.stringify(memory));
    } catch {
      // Stockage bloqué ou plein : la mémoire reste valable tant que la page est ouverte.
    }
  }

  return {
    /** Un événement vient d'être raconté (game est l'état qui le suit). */
    report(event, game) {
      if (event.type === "cardDrawn" && event.playerId === game.you && event.cards?.length > 0) {
        store.setState({ drawn: { count: event.cards.length, version: event.version } });
      }
      keep(noteAttacks(memoryOf(game.you), [event], game.you));
    },

    /** L'état du serveur est affiché : si mon tour commence, les attaques reçues sont montrées. */
    settle(game) {
      const { attacks, memory: next } = takeAttacks(memoryOf(game.you), game);
      keep(next);
      if (attacks.length > 0) store.setState({ attackNews: { attacks } });
    },
  };
}
