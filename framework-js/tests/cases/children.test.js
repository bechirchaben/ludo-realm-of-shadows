// Comparaison des enfants : clés, positions, remplacement, mélanges au hasard.

import { Component, render } from "../../src/framework.js";
import { contentOf, equal, isTrue, newRoot, randomFrom, test } from "../testTools.js";

const list = (keys) => ({ tag: "ul", children: keys.map((key) => ({ tag: "li", key, children: [key] })) });

/** Affiche deux listes de suite ; retourne les éléments par texte, avant et après. */
function showBoth(before, after) {
  const root = newRoot();
  const elements = () => new Map([...root.firstChild.childNodes].map((li) => [li.textContent, li]));
  render(root, list(before));
  const old = elements();
  render(root, list(after));
  equal([...elements().keys()], after, "ordre");
  return { old, now: elements() };
}

test("clés : déplacer ne recrée rien", () => {
  for (const order of ["dabc", "bcda", "dcba", "acbd"]) {
    const { old, now } = showBoth([..."abcd"], [...order]);
    for (const key of order) isTrue(old.get(key) === now.get(key), `${key} gardé dans ${order}`);
  }
});

test("clés : ajouter et retirer ne touche pas aux autres", () => {
  const { old, now } = showBoth([..."abc"], [..."ncam"]);
  isTrue(old.get("a") === now.get("a"), "a gardé");
  isTrue(old.get("c") === now.get("c"), "c gardé");
  equal(now.has("b"), false);
});

test("clés : 1 et \"1\" sont la même", async () => {
  const root = newRoot();
  render(root, { tag: "ul", key: 5, children: [{ tag: "li", key: 1 }] });
  const item = root.firstChild.firstChild;
  render(root, { tag: "ul", key: "5", children: [{ tag: "li", key: "1" }] });
  isTrue(root.firstChild.firstChild === item, "élément gardé");
  render(root, { tag: "ul", key: "5", children: [{ tag: "li", key: null }, { tag: "li", key: null }] });
  equal(root.firstChild.childNodes.length, 2, "key null : pas de key");
});

test("sans clé : mis à jour par position", () => {
  const root = newRoot();
  const view = (texts) => ({ tag: "ul", children: texts.map((text) => ({ tag: "li", children: [text] })) });
  render(root, view(["a", "b"]));
  const first = root.firstChild.firstChild;
  render(root, view(["x", "b", "c"]));
  equal(contentOf(root), "<ul><li>x</li><li>b</li><li>c</li></ul>");
  isTrue(root.firstChild.firstChild === first, "premier élément réutilisé");
  render(root, view([]));
  equal(contentOf(root), "<ul></ul>");
});

test("enfant sous condition : les suivants ne sont pas recréés", () => {
  const root = newRoot();
  const view = (message) => ({ tag: "form", children: [message && { tag: "p", children: [message] }, { tag: "input" }] });
  render(root, view(null));
  const input = root.firstChild.firstChild;
  render(root, view("Erreur"));
  equal(root.firstChild.childNodes.length, 2);
  isTrue(root.firstChild.childNodes[1] === input, "champ gardé");
  render(root, view(null));
  isTrue(root.firstChild.firstChild === input, "champ gardé au retrait");
});

test("autre balise, texte ou autre clé : remplacé à sa place", () => {
  const root = newRoot();
  const view = (middle) => ({ tag: "div", children: ["a", middle, "c"] });
  render(root, view({ tag: "b", children: ["1"] }));
  render(root, view({ tag: "i", children: ["2"] }));
  equal(contentOf(root), "<div>a<i>2</i>c</div>");
  render(root, view("3"));
  equal(contentOf(root), "<div>a3c</div>");
  const element = root.firstChild;
  render(root, { tag: "div", key: "autre" });
  isTrue(root.firstChild !== element, "autre clé : autre élément");
});

// --- Mélanges au hasard ---

let presentRows = 0;

/** Compte ses exemplaires présents ; n'affiche rien, un <b> ou un <li>. */
class Row extends Component {
  didMount() {
    presentRows++;
  }
  willUnmount() {
    presentRows--;
  }
  render() {
    const { name, size } = this.props;
    if (size === 0) return null;
    return size === 1 ? { tag: "b", children: [name] } : { tag: "li", props: { class: `s${size}` }, children: [name] };
  }
}

function shuffledLetters(random) {
  const letters = [..."abcdefgh"].filter(() => random(2) === 0);
  for (let i = letters.length - 1; i > 0; i--) {
    const j = random(i + 1);
    [letters[i], letters[j]] = [letters[j], letters[i]];
  }
  return letters;
}

/** Enfants au hasard : composants, balises, listes imbriquées, textes, absents. */
function randomChildren(random, depth = 0) {
  const children = shuffledLetters(random).map((key) => {
    if (random(3) === 0) return { tag: Row, key, props: { name: key, size: random(4) } };
    const isNested = depth < 2 && random(4) === 0;
    return { tag: random(5) === 0 ? "p" : "li", key, children: isNested ? randomChildren(random, depth + 1) : [key] };
  });
  const position = random(children.length + 1);
  children.splice(position, 0, random(2) === 0 && "texte", [random(2) === 0 && { tag: "hr" }]);
  return children;
}

function countRows(structure) {
  if (Array.isArray(structure)) return structure.reduce((sum, child) => sum + countRows(child), 0);
  if (!structure?.tag) return 0;
  return (structure.tag === Row ? 1 : 0) + countRows(structure.children ?? []);
}

test("500 mélanges au hasard : même résultat qu'un affichage neuf", () => {
  const random = randomFrom(2026);
  const root = newRoot();
  for (let round = 0; round < 500; round++) {
    const structure = { tag: "ul", children: randomChildren(random) };
    render(root, structure);
    equal(presentRows, countRows(structure), `tour ${round}, composants présents`);

    const fresh = newRoot();
    render(fresh, structure);
    equal(contentOf(root), contentOf(fresh), `tour ${round}`);
    render(fresh, null);
  }
  render(root, null);
  equal(presentRows, 0, "tout est démonté à la fin");
});
