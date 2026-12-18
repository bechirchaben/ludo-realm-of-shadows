// Nouvelles des cartes, tirées des événements joués par game/gameView.js : mes
// pioches (pour l'animation de la main) et les attaques reçues (pour la fenêtre
// « Vous avez été touché ! », un piège tout de suite). Elles sont écrites dans le
// store sous forme de demandes (game/gameStore.js : drawn, attackNews). Aucun accès à la page : la
// mémoire des attaques passe par `load` et `save`. Vérifié par attackNews.check.js.

import { waitFor } from "../utils/wait.js";
import { EMPTY_MEMORY, noteAttacks, readMemory, takeAttacks, takeTrap } from "./attackNews.js";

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

  /**
   * Un piège vient de tomber sur moi : la fenêtre s'ouvre tout de suite (`now` : elle
   * reste ouverte même si mon tour passe). Renvoie la demande, ou null si déjà montré.
   */
  function showTrap(event, game) {
    const next = takeTrap(memoryOf(game.you), event, game.you);
    if (!next) return null;
    keep(next);
    const news = { attacks: [event], now: true };
    store.setState({ attackNews: news });
    return news;
  }

  return {
    /**
     * Avant l'animation d'un piège tombé sur moi : la fenêtre s'ouvre, et la promesse
     * attend « J'ai compris » (la fenêtre remet attackNews à null). Le héros recule
     * ensuite seulement. Interrompue (onglet caché) : elle n'attend plus.
     */
    readTrap(event, game, signal) {
      const news = showTrap(event, game);
      return news ? waitFor(store, (state) => state.attackNews !== news, signal) : Promise.resolve();
    },

    /** Un événement vient d'être raconté (game est l'état qui le suit). */
    report(event, game) {
      if (event.type === "cardDrawn" && event.playerId === game.you && event.cards?.length > 0) {
        store.setState({ drawn: { count: event.cards.length, version: event.version } });
      }
      keep(noteAttacks(memoryOf(game.you), [event], game.you));
      // Sans animation (onglet caché, animations réduites) : la fenêtre s'ouvre sans attendre.
      showTrap(event, game);
    },

    /** L'état du serveur est affiché : si mon tour commence, les attaques reçues sont montrées. */
    settle(game) {
      const { attacks, memory: next } = takeAttacks(memoryOf(game.you), game);
      keep(next);
      if (attacks.length > 0) store.setState({ attackNews: { attacks } });
    },
  };
}
