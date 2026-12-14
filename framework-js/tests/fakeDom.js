// Faux DOM minimal pour lancer les tests avec Node, sans navigateur : seulement
// ce que le moteur utilise. Les mêmes tests tournent aussi avec le vrai DOM dans
// tests/index.html ; le focus, le SVG et l'historique ne sont vérifiés que là.

const HTML_NAMESPACE = "http://www.w3.org/1999/xhtml";

class FakeNode extends EventTarget {
  parentNode = null;
  childNodes = [];

  get firstChild() {
    return this.childNodes[0] ?? null;
  }

  get nextSibling() {
    const siblings = this.parentNode?.childNodes ?? [];
    return siblings[siblings.indexOf(this) + 1] ?? null;
  }

  insertBefore(node, reference) {
    node.remove();
    const index = reference ? this.childNodes.indexOf(reference) : this.childNodes.length;
    if (index < 0) throw new Error("insertBefore : repère absent de ce parent");
    this.childNodes.splice(index, 0, node);
    node.parentNode = this;
    return node;
  }

  appendChild(node) {
    return this.insertBefore(node, null);
  }

  remove() {
    if (!this.parentNode) return;
    const siblings = this.parentNode.childNodes;
    siblings.splice(siblings.indexOf(this), 1);
    this.parentNode = null;
  }

  replaceWith(node) {
    if (!this.parentNode) return;
    this.parentNode.insertBefore(node, this);
    this.remove();
  }

  replaceChildren(...nodes) {
    [...this.childNodes].forEach((child) => child.remove());
    nodes.forEach((node) => this.appendChild(node));
  }

  contains(node) {
    return node === this || this.childNodes.some((child) => child.contains(node));
  }

  get textContent() {
    return this.data ?? this.childNodes.map((child) => child.textContent).join("");
  }
}

class FakeText extends FakeNode {
  nodeType = 3;

  constructor(data) {
    super();
    this.data = data;
  }
}

class FakeElement extends FakeNode {
  nodeType = 1;
  #attributes = new Map();

  constructor(tag, namespaceURI = HTML_NAMESPACE) {
    super();
    this.localName = tag;
    this.tagName = namespaceURI === HTML_NAMESPACE ? tag.toUpperCase() : tag;
    this.namespaceURI = namespaceURI;
    if (["INPUT", "TEXTAREA", "SELECT"].includes(this.tagName)) this.value = "";
    if (this.tagName === "INPUT") this.checked = false;
  }

  get attributes() {
    return [...this.#attributes].map(([name, value]) => ({ name, value }));
  }

  getAttribute(name) {
    return this.#attributes.get(name) ?? null;
  }

  setAttribute(name, value) {
    this.#attributes.set(name, String(value));
  }

  removeAttribute(name) {
    this.#attributes.delete(name);
  }
}

/** Installe `document` et `window` pour les tests. */
export function installFakeDom() {
  globalThis.document = {
    activeElement: null,
    createElement: (tag) => new FakeElement(tag),
    createElementNS: (namespace, tag) => new FakeElement(tag, namespace),
    createTextNode: (data) => new FakeText(data),
  };
  globalThis.window = globalThis;
}
