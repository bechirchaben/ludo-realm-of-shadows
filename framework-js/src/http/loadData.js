// Expose à un composant où en est une demande au serveur, dans son état.

export const LOADING = "loading";
export const SUCCESS = "success";
export const FAILURE = "failure";

// Demande en cours de chaque composant, par nom : composant → Map(nom → contrôleur).
const currentByComponent = new WeakMap();

/** Annule la demande précédente du même nom, et retourne le contrôleur de la nouvelle. */
function replaceCurrent(component, name) {
  if (!currentByComponent.has(component)) currentByComponent.set(component, new Map());
  const current = currentByComponent.get(component);
  current.get(name)?.abort();
  const controller = new AbortController();
  current.set(name, controller);
  return controller;
}

/**
 * Lance une demande et range son avancement dans component.state[name] :
 *   { status: LOADING | SUCCESS | FAILURE, data, error }
 * `data` garde la dernière réponse pendant un nouveau chargement.
 *
 *   didMount() {
 *     loadData(this, "article", (signal) => http.get("/articles/12", { signal }));
 *   }
 *
 * Une seconde demande du même nom annule la première : une réponse en retard ne
 * remplace jamais une réponse plus récente. Le démontage annule aussi. Pour un
 * envoi (POST), vérifiez donc que status n'est pas LOADING avant de rappeler.
 *
 * @param {import("../core/Component.js").default} component
 * @param {string} name propriété de l'état à remplir
 * @param {(signal: AbortSignal) => Promise<unknown>} load
 * @returns {Promise<void>} résolue à la fin, réussie ou non
 */
export async function loadData(component, name, load) {
  const controller = replaceCurrent(component, name);
  const data = component.state[name]?.data ?? null;
  component.setState({ [name]: { status: LOADING, data, error: null } });
  let result;
  try {
    const signal = AbortSignal.any([component.signal, controller.signal]);
    result = { status: SUCCESS, data: await load(signal), error: null };
  } catch (error) {
    result = { status: FAILURE, data, error };
  }
  if (!controller.signal.aborted) component.setState({ [name]: result });
}
