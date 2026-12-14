/** Deux objets ont-ils les mêmes valeurs, à un niveau ? */
function sameValues(a, b) {
  const keys = Object.keys(a);
  return keys.length === Object.keys(b).length && keys.every((key) => Object.is(a[key], b[key]));
}

/**
 * Recopie une partie d'un store dans l'état d'un composant, et la tient à jour
 * jusqu'à son démontage. À appeler dans le constructeur : le premier rendu a
 * déjà les valeurs.
 *
 *   constructor(props) {
 *     super(props);
 *     followStore(this, sessionStore, (state) => ({ userName: state.user.name }));
 *   }
 *
 * @param {import("../core/Component.js").default} component
 * @param {ReturnType<import("./createStore.js").default>} store
 * @param {(state: object) => object} select ce dont le composant a besoin : il
 *   n'est redessiné que si une de ces valeurs change
 */
export default function followStore(component, store, select = (state) => state) {
  let shown = select(store.getState());
  component.setState(shown);
  store.subscribe((state) => {
    const selected = select(state);
    if (sameValues(shown, selected)) return;
    shown = selected;
    component.setState(selected);
  }, { signal: component.signal });
}
