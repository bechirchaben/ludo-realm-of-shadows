// Moteur de rendu : crée, met à jour et retire les éléments de la page à partir
// des nœuds du DOM virtuel (core/virtualNode.js). Trois opérations :
//   mountNode    nœud → nouvel élément
//   updateNode   comparaison de l'ancien nœud et du nouveau, retouches du DOM
//   unmountNode  nettoyage avant de retirer un élément
//
// `tasks` : appels à faire une fois le DOM en place (voir core/lifecycle.js).
//
// Si un composant échoue (erreur dans render, propriété refusée), il garde son
// ancien affichage et le reste est mis à jour. Les nœuds décrivent donc toujours
// ce qui est vraiment dans la page, et le rendu suivant peut tout réparer.

import runSafely from "../utils/runSafely.js";
import { assertType } from "../utils/typeChecker.js";
import Component from "./Component.js";
import { removeHandlers, updateAttributes, updateFieldProperties } from "./elementProps.js";
import {
  createInstance, planDidMount, planDidUpdate, renderInstance, runTasks, stopInstance,
} from "./lifecycle.js";
import placeChildren from "./placeChildren.js";
import { checkTag } from "./safety.js";
import { TEXT, toChildNodes, toNode } from "./virtualNode.js";

const SVG_NAMESPACE = "http://www.w3.org/2000/svg";

const isComponent = (node) => typeof node.tag === "function";
const isClass = (tag) => tag.prototype instanceof Component;

/** Élément de la page d'un nœud. Celui d'un composant est celui qu'il affiche. */
export const domOf = (node) => (isComponent(node) ? domOf(node.rendered) : node.dom);

/** Un enfant de <svg> est créé comme élément SVG, sauf sous <foreignObject>. */
const isInsideSvg = (parent) =>
  parent?.namespaceURI === SVG_NAMESPACE && parent.localName !== "foreignObject";

// --- Création ---------------------------------------------------------------

/**
 * Crée tout ou rien : en cas d'erreur, les composants déjà créés dessous sont
 * arrêtés, et leurs appels prévus oubliés, car ils ne seront jamais affichés.
 * @param {Element|null} parent futur parent (pour le SVG) ; l'appelant insère
 * @returns {Node} l'élément créé
 */
export function mountNode(node, parent, tasks) {
  const taskCount = tasks.length;
  try {
    buildNode(node, parent, tasks);
  } catch (error) {
    unmountNode(node);
    tasks.length = taskCount;
    throw error;
  }
  return domOf(node);
}

function buildNode(node, parent, tasks) {
  if (node.tag === TEXT) node.dom = document.createTextNode(node.text);
  else if (isComponent(node)) buildComponent(node, parent, tasks);
  else buildElement(node, parent, tasks);
}

function buildElement(node, parent, tasks) {
  const { tag, props } = node;
  checkTag(tag);
  const element = tag === "svg" || isInsideSvg(parent)
    ? document.createElementNS(SVG_NAMESPACE, tag)
    : document.createElement(tag);
  node.dom = element;
  updateAttributes(element, {}, props);
  node.childNodes = toChildNodes(node.children);
  for (const child of node.childNodes.values()) {
    buildNode(child, element, tasks);
    element.appendChild(domOf(child));
  }
  updateFieldProperties(element, {}, props);
  updateRef(node, null, tasks);
}

/**
 * ref reçoit l'élément une fois dans la page, puis null à son retrait. Une autre
 * fonction à un rendu suivant n'est pas appelée : une fonction fléchée est neuve
 * à chaque rendu, et un ref qui donne le focus le reprendrait sans cesse.
 * L'appel est prévu pour plus tard : un autre rendu a pu passer entre-temps (lancé
 * par le didMount d'un enfant). On regarde donc la propriété au moment de l'appel.
 */
function updateRef(node, oldRef, tasks) {
  const { ref } = node.props;
  if (!ref && node.hasRef) {
    node.hasRef = false;
    runSafely(() => oldRef(null));
  } else if (ref && !node.hasRef) {
    tasks.push(() => {
      if (node.isRemoved || node.hasRef || !node.props.ref) return;
      node.hasRef = true;
      node.props.ref(node.dom);
    });
  }
}

/** Les enfants donnés à un composant sont aussi lisibles dans ses propriétés. */
const propsWithChildren = (node) => ({ ...node.props, children: node.children });

function checkProps(tag, props) {
  if (tag.propTypes) assertType(props, { type: "object", properties: tag.propTypes }, `Composant ${tag.name}`);
}

function buildComponent(node, parent, tasks) {
  const props = propsWithChildren(node);
  checkProps(node.tag, props);
  if (!isClass(node.tag)) {
    node.rendered = toNode(node.tag(props, node.children));
    buildNode(node.rendered, parent, tasks);
    return;
  }
  const instance = createInstance(node.tag, props);
  node.instance = instance;
  instance._internal.refresh = () => refreshInstance(node);
  node.rendered = renderInstance(instance);
  buildNode(node.rendered, parent, tasks);
  planDidMount(instance, tasks);
}

// --- Mise à jour ------------------------------------------------------------

/**
 * Transforme l'affichage de `node` pour qu'il corresponde à `next`.
 * @returns {object} le nœud à garder : `node` mis à jour, ou `next` s'il le remplace
 */
export function updateNode(node, next, tasks) {
  if (node.tag !== next.tag || node.key !== next.key) return replaceNode(node, next, tasks);
  if (node.tag === TEXT) updateText(node, next);
  else if (isComponent(node)) updateComponent(node, next, tasks);
  else updateElement(node, next, tasks);
  return node;
}

/** Type différent : rien à réutiliser. Le nouveau est prêt avant de retirer l'ancien. */
function replaceNode(node, next, tasks) {
  const oldDom = domOf(node);
  const newDom = mountNode(next, oldDom.parentNode, tasks);
  unmountNode(node);
  oldDom.replaceWith(newDom);
  return next;
}

function updateText(node, next) {
  if (node.text !== next.text) node.dom.data = next.text;
  node.text = next.text;
}

function updateElement(node, next, tasks) {
  const nextChildren = toChildNodes(next.children); // refuse une key en double avant tout changement
  const oldProps = node.props;
  updateAttributes(node.dom, oldProps, next.props);
  node.props = next.props;
  try {
    updateChildren(node, nextChildren, tasks);
  } finally {
    updateFieldProperties(node.dom, oldProps, next.props);
    updateRef(node, oldProps.ref, tasks);
  }
}

/**
 * Même identité (key ou position) : mis à jour. Sinon : créé, ou retiré. Un enfant
 * en échec n'arrête pas ses voisins ; la première erreur est levée à la fin.
 */
function updateChildren(node, nextChildren, tasks) {
  const childNodes = new Map();
  const errors = [];
  for (const [identity, next] of nextChildren) {
    const child = node.childNodes.get(identity);
    try {
      if (!child) mountNode(next, node.dom, tasks);
      childNodes.set(identity, child ? updateNode(child, next, tasks) : next);
    } catch (error) {
      errors.push(error);
      if (child) childNodes.set(identity, child);
    }
  }
  for (const [identity, child] of node.childNodes) {
    if (!nextChildren.has(identity)) removeNode(child);
  }
  node.childNodes = childNodes;
  placeChildren(node.dom, [...childNodes.values()].map(domOf));
  if (errors.length > 0) throw errors[0];
}

function updateComponent(node, next, tasks) {
  const props = propsWithChildren(next);
  checkProps(next.tag, props);
  if (node.instance) updateInstance(node, props, tasks);
  else node.rendered = updateNode(node.rendered, toNode(next.tag(props, next.children)), tasks);
}

function updateInstance(node, props, tasks) {
  const { instance } = node;
  const { shownProps: oldProps, shownState: oldState } = instance._internal;
  instance.props = props;
  const rendered = renderInstance(instance);
  try {
    node.rendered = updateNode(node.rendered, rendered, tasks);
  } finally {
    planDidUpdate(instance, oldProps, oldState, tasks);
  }
}

/** Après un setState : seul ce composant, avec ses enfants, est comparé. */
function refreshInstance(node) {
  const tasks = [];
  try {
    updateInstance(node, node.instance.props, tasks);
  } finally {
    runTasks(tasks);
  }
}

// --- Retrait ----------------------------------------------------------------

/**
 * Nettoie un nœud puis ses enfants, avant leur retrait de la page. Après un échec
 * de mountNode, une partie du nœud peut ne pas exister encore.
 */
function unmountNode(node) {
  node.isRemoved = true;
  if (isComponent(node)) {
    if (node.instance) stopInstance(node.instance);
    if (node.rendered) unmountNode(node.rendered);
  } else if (node.childNodes) {
    removeHandlers(node.dom);
    for (const child of node.childNodes.values()) unmountNode(child);
    if (node.hasRef) runSafely(() => node.props.ref(null));
  }
}

/** Nettoie un nœud et le retire de la page. */
export function removeNode(node) {
  unmountNode(node);
  domOf(node).remove();
}
