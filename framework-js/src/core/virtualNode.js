// DOM virtuel : transforme une structure { tag, key, props, children } écrite
// par l'application en nœud interne, que le moteur garde en mémoire pour le
// comparer au rendu suivant.
//
// Trois sortes de nœuds, selon `tag` :
//   texte     { tag: TEXT, text, dom }
//   balise    { tag: "div", key, props, children, dom, childNodes }
//   composant { tag: fonction ou classe, key, props, children, rendered, instance }
// `children` contient les structures reçues, `childNodes` leurs nœuds ; `rendered`
// est le nœud de ce que le composant affiche ; `instance` n'existe que pour une
// classe. dom, childNodes, rendered et instance sont remplis par core/engine.js.

export const TEXT = "#text";

const isMissing = (value) => value === undefined || value === null;

/** Valeurs qui n'affichent rien : permet d'écrire `condition && structure`. */
const isEmpty = (structure) =>
  isMissing(structure) || typeof structure === "boolean";

const textNode = (text) => ({ tag: TEXT, text });

const asList = (children) => (Array.isArray(children) ? children : [children]);

/**
 * Nœud d'une seule structure. Rien à afficher donne un texte vide : chaque nœud
 * a ainsi toujours exactement un élément dans la page, qui garde sa place.
 */
export function toNode(structure) {
  if (isEmpty(structure)) return textNode("");
  if (typeof structure === "string" || typeof structure === "number") return textNode(String(structure));
  if (Array.isArray(structure)) {
    throw new TypeError("Une seule structure attendue, reçu un tableau : entourez-le d'une balise.");
  }
  const { tag, key, props, children } = structure;
  if (typeof tag !== "function" && (typeof tag !== "string" || tag === "")) {
    throw new TypeError(`Structure invalide : tag doit être un nom de balise ou un composant, reçu ${typeof tag}.`);
  }
  if (props?.key !== undefined) {
    throw new TypeError("key se place à côté de tag, pas dans props.");
  }
  // En texte : key 1 et key "1" désignent le même enfant.
  return { tag, key: isMissing(key) ? null : String(key), props: props ?? {}, children: asList(children ?? []) };
}

/**
 * Nœuds des enfants, rangés par identité : sa `key` si l'enfant en a une, sinon sa
 * position. C'est elle qui permet de reconnaître « le même » enfant d'un rendu à
 * l'autre. Un enfant vide (null, false) compte dans les positions : afficher ou
 * cacher un élément ne décale pas les suivants. Un tableau dans le tableau est
 * aplati, avec ses propres positions.
 * @returns {Map<string, object>} dans l'ordre d'affichage
 */
export function toChildNodes(children, nodes = new Map(), prefix = "") {
  children.forEach((child, index) => {
    const position = `${prefix}${index}`;
    if (Array.isArray(child)) {
      toChildNodes(child, nodes, `${position}.`);
      return;
    }
    if (isEmpty(child)) return;
    const node = toNode(child);
    const identity = isMissing(node.key) ? position : `${prefix}key:${node.key}`;
    if (nodes.has(identity)) {
      throw new Error(`Deux enfants de la même liste ont la même key : « ${node.key} ».`);
    }
    nodes.set(identity, node);
  });
  return nodes;
}
