// Affichage d'une application dans un élément de la page.

import { assertType } from "../utils/typeChecker.js";
import { mountNode, removeNode, updateNode } from "./engine.js";
import { runTasks } from "./lifecycle.js";
import { toNode } from "./virtualNode.js";

// Ce qui est affiché dans chaque conteneur : élément → nœud du DOM virtuel.
const roots = new WeakMap();

/**
 * Premier appel : remplace le contenu de rootElement. Appels suivants : compare
 * avec ce qui est affiché et ne change que les différences.
 *
 * Une erreur dans un constructeur ou dans un render() est levée ici. Au premier
 * appel, le contenu de départ du conteneur reste alors en place ; ensuite, seul le
 * composant en échec garde son ancien affichage.
 * @param {Element} rootElement
 * @param {object|string|number|null} structure
 */
export default function render(rootElement, structure) {
  assertType(rootElement, "object", "render, rootElement");
  const next = toNode(structure);
  const tasks = [];
  const shown = roots.get(rootElement);
  try {
    if (shown) {
      roots.set(rootElement, updateNode(shown, next, tasks));
    } else {
      rootElement.replaceChildren(mountNode(next, rootElement, tasks));
      roots.set(rootElement, next);
    }
  } finally {
    runTasks(tasks); // même après une erreur : le reste a pu être affiché
  }
}

/** Retire tout : willUnmount, écouteurs et minuteries des composants, éléments. */
export function unmount(rootElement) {
  const shown = roots.get(rootElement);
  if (!shown) return;
  roots.delete(rootElement);
  removeNode(shown);
}
