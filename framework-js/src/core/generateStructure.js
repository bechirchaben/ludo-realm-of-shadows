// Structure → élément du DOM, une seule fois. Exemple de structure :
//
//   {
//     tag: "div",
//     props: { id: "foo", onClick: () => alert("Clic !") },
//     children: [{ tag: "p", children: ["Bonjour"] }, "Coucou"],
//   }

import { mountNode } from "./engine.js";
import { toNode } from "./virtualNode.js";

/**
 * Crée l'élément sans l'insérer : à l'appelant de le placer dans la page. Pour un
 * affichage qui évolue, utilisez plutôt render() (core/render.js) : ici, on ne
 * sait pas quand l'élément entre dans la page ni quand il en sort, donc ref,
 * didMount et willUnmount ne sont jamais appelés.
 * @param {object|string|number|null} structure
 * @returns {Node}
 */
export default function generateStructure(structure) {
  return mountNode(toNode(structure), null, []);
}
