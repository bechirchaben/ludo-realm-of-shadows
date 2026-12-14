// État partagé par plusieurs composants (« store ») : un objet unique, lu et
// changé seulement par les fonctions ci-dessous.

import runSafely from "../utils/runSafely.js";
import { assertType } from "../utils/typeChecker.js";

/**
 * @param {object} initialState
 * @returns {{
 *   getState: () => object,
 *   setState: (change: object|((state: object) => object)) => void,
 *   subscribe: (listener: (state: object) => void, options?: {signal?: AbortSignal}) => () => void
 * }}
 */
export default function createStore(initialState) {
  assertType(initialState, "object", "createStore");
  let state = { ...initialState };
  const listeners = new Set();

  return {
    getState: () => state,

    /** Même règle que Component.setState : fusionne, puis prévient les abonnés. */
    setState(change) {
      const partial = typeof change === "function" ? change(state) : change;
      assertType(partial, "object", "store.setState");
      state = { ...state, ...partial };
      for (const listener of [...listeners]) {
        // Un abonné peut en avoir désabonné un autre pendant la boucle.
        if (listeners.has(listener)) runSafely(() => listener(state));
      }
    },

    /** @returns désabonnement ; fait tout seul quand `signal` est coupé */
    subscribe(listener, { signal } = {}) {
      assertType(listener, "function", "store.subscribe");
      const unsubscribe = () => {
        listeners.delete(listener);
      };
      if (signal?.aborted) return unsubscribe;
      listeners.add(listener);
      signal?.addEventListener("abort", unsubscribe, { once: true });
      return unsubscribe;
    },
  };
}
