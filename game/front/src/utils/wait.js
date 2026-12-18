/**
 * Attend une durée, ou moins si le signal est interrompu. Ne rejette jamais :
 * une animation interrompue passe simplement à la suite.
 * @param {number} ms
 * @param {AbortSignal} signal
 * @returns {Promise<void>}
 */
export function wait(ms, signal) {
  return new Promise((resolve) => {
    if (signal.aborted) {
      resolve();
      return;
    }
    function finish() {
      clearTimeout(timer);
      signal.removeEventListener("abort", finish);
      resolve();
    }
    const timer = setTimeout(finish, ms);
    signal.addEventListener("abort", finish);
  });
}

/**
 * Attend qu'un état partagé (createStore du framework) remplisse une condition, ou que
 * le signal soit interrompu. Ne rejette jamais. L'abonnement est libéré à la fin.
 * @param {{getState: () => object, subscribe: Function}} store
 * @param {(state: object) => boolean} isDone
 * @param {AbortSignal} signal
 * @returns {Promise<void>}
 */
export function waitFor(store, isDone, signal) {
  return new Promise((resolve) => {
    if (signal.aborted || isDone(store.getState())) {
      resolve();
      return;
    }
    const done = new AbortController();
    function finish() {
      done.abort();
      resolve();
    }
    signal.addEventListener("abort", finish, { signal: done.signal });
    store.subscribe((state) => {
      if (isDone(state)) finish();
    }, { signal: done.signal });
  });
}
