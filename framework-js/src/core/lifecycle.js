// Vie d'un composant écrit en classe : création, rendu, didMount, didUpdate,
// arrêt. Ces fonctions ne connaissent pas le DOM ; core/engine.js les appelle au
// bon moment.
//
// `tasks` : liste des appels à faire une fois le DOM en place. Les enfants y
// entrent avant leurs parents.

import runSafely from "../utils/runSafely.js";
import { cancelRender } from "./renderQueue.js";
import { toNode } from "./virtualNode.js";

export function createInstance(tag, props) {
  const instance = new tag(props);
  instance.props = props; // même si le constructeur a oublié super(props)
  return instance;
}

/**
 * Appelle render() et retient ce qu'il affiche. cancelRender vient avant : un
 * setState plus ancien est compris dans ce rendu, mais un setState fait pendant
 * le rendu, par exemple par un enfant, en demande un autre.
 * @returns {object} nœud de ce que le composant veut afficher
 */
export function renderInstance(instance) {
  const { _internal, props, state } = instance;
  cancelRender(instance);
  const rendered = toNode(instance.render());
  _internal.shownProps = props;
  _internal.shownState = state;
  return rendered;
}

/** Un composant arrêté avant son tour (signal coupé) n'est plus prévenu de rien. */
export function planDidMount(instance, tasks) {
  tasks.push(() => {
    if (instance.signal.aborted) return;
    instance._internal.isMounted = true;
    instance.didMount?.();
  });
}

export function planDidUpdate(instance, oldProps, oldState, tasks) {
  tasks.push(() => {
    if (!instance.signal.aborted) instance.didUpdate?.(oldProps, oldState);
  });
}

export function runTasks(tasks) {
  tasks.forEach(runSafely);
}

/** willUnmount répond à didMount : il n'est pas appelé si rien n'a été affiché. */
export function stopInstance(instance) {
  const { isMounted, unmounting, timers } = instance._internal;
  if (isMounted) runSafely(() => instance.willUnmount?.());
  unmounting.abort();
  timers.forEach((timer) => clearTimeout(timer));
  timers.clear();
  cancelRender(instance);
}
