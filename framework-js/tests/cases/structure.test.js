// Structure → DOM : enfants, attributs, événements, champs, sécurité.

import { Component, generateStructure, render } from "../../src/framework.js";
import { contentOf, equal, fails, htmlOf, isTrue, newRoot, test } from "../testTools.js";

const html = (structure) => htmlOf(generateStructure(structure));

test("structure : balises, textes, nombres, tableaux, enfants vides", () => {
  const children = ["texte", 0, null, false, undefined, [{ tag: "i" }, ["b"]], { tag: "p", children: [12] }];
  equal(html({ tag: "div", props: { id: "a" }, children }), '<div id="a">texte0<i></i>b<p>12</p></div>');
});

test("structure : balise en fonction, avec props et enfants", () => {
  const Title = ({ level }, children) => ({ tag: `h${level}`, children });
  equal(html({ tag: Title, props: { level: 2 }, children: ["Bonjour"] }), "<h2>Bonjour</h2>");
});

test("attributs : données, booléens, aria, valeurs absentes", () => {
  const props = { dataUserName: "x", dataId: 0, hidden: "", title: null, lang: undefined, inert: false, download: true };
  equal(html({ tag: "a", props }), '<a data-id="0" data-user-name="x" download="" hidden=""></a>');
  const aria = { "aria-hidden": true, "aria-busy": false, "aria-label": null };
  equal(html({ tag: "a", props: aria }), '<a aria-busy="false" aria-hidden="true"></a>');
});

test("attributs : ajout, changement, retrait sur le même élément", () => {
  const root = newRoot();
  render(root, { tag: "p", props: { class: "a", dataOpen: true, title: "t" } });
  const element = root.firstChild;
  render(root, { tag: "p", props: { class: "b", id: "n" } });
  equal(contentOf(root), '<p class="b" id="n"></p>');
  isTrue(root.firstChild === element, "même élément");
});

test("XSS : un texte reste un texte", () => {
  const root = newRoot();
  const attack = "<img src=x onerror=alert(1)>";
  render(root, { tag: "p", props: { title: attack }, children: [attack] });
  equal(root.firstChild.childNodes.length, 1);
  equal(root.firstChild.firstChild.nodeType, 3, "nœud texte");
  equal(root.firstChild.textContent, attack);
  equal(root.firstChild.getAttribute("title"), attack);
});

test("XSS : HTML, scripts et événements en texte refusés", async () => {
  const refused = (tag, props, text) => fails(() => generateStructure({ tag, props }), text);
  await refused("p", { innerHTML: "<b>" }, "innerHTML");
  await refused("p", { OuterHtml: "<b>" }, "OuterHtml");
  await refused("iframe", { srcdoc: "<b>" }, "srcdoc");
  await refused("p", { onClick: "alert(1)" }, "onClick");
  await refused("p", { onclick: "alert(1)" }, "onclick");
  await refused("p", { onclick: () => {} }, "onclick");
  await refused("SCRIPT", {}, "script");
  await refused("svg:script", {}, "script");
});

test("XSS : adresses javascript: refusées, les autres acceptées", async () => {
  const attacks = ["javascript:alert(1)", " JavaScript:alert(1)", "java\nscript:alert(1)", "\u0001javascript:alert(1)"];
  for (const address of attacks) {
    await fails(() => generateStructure({ tag: "a", props: { href: address } }), "javascript:");
    await fails(() => generateStructure({ tag: "button", props: { formaction: address } }), "javascript:");
  }
  equal(html({ tag: "a", props: { href: "/aide?sujet=javascript:" } }), '<a href="/aide?sujet=javascript:"></a>');
  equal(html({ tag: "a", props: { title: "javascript: les bases" } }), '<a title="javascript: les bases"></a>');
});

test("XSS : adresses javascript: refusées dans une animation SVG", async () => {
  const attack = "javascript:alert(1)";
  for (const props of [{ to: attack }, { from: attack }, { by: attack }, { values: `/a; ${attack}` }]) {
    await fails(() => generateStructure({ tag: "set", props: { attributeName: "href", ...props } }), "javascript:");
  }
  equal(html({ tag: "set", props: { to: "/b", values: "0;1" } }), '<set to="/b" values="0;1"></set>');
});

test("XSS : refusé aussi pendant une mise à jour", async () => {
  const root = newRoot();
  render(root, { tag: "a", props: { href: "/ok" } });
  await fails(() => render(root, { tag: "a", props: { href: "javascript:alert(1)" } }), "javascript:");
  equal(contentOf(root), '<a href="/ok"></a>');
});

test("structure mal écrite : message clair", async () => {
  await fails(() => generateStructure({ children: [] }), "tag doit être");
  await fails(() => generateStructure({ tag: "p", props: { key: 1 } }), "key se place à côté de tag");
  await fails(() => generateStructure({ tag: "p", props: { style: { color: "red" } } }), "style");
  await fails(() => generateStructure([{ tag: "p" }]), "un tableau");
  const twins = [{ tag: "li", key: 1 }, { tag: "li", key: 1 }];
  await fails(() => generateStructure({ tag: "ul", children: twins }), "même key : « 1 »");
});

test("événements : un seul écouteur, toujours le dernier gestionnaire", () => {
  const root = newRoot();
  const calls = [];
  for (let i = 1; i <= 3; i++) render(root, { tag: "button", props: { onClick: () => calls.push(i) } });
  root.firstChild.dispatchEvent(new Event("click"));
  equal(calls, [3]);
  render(root, { tag: "button", props: { onClick: null } });
  root.firstChild.dispatchEvent(new Event("click"));
  equal(calls, [3], "après retrait");
});

test("ref : ajoutée ou retirée sur un élément gardé ; une autre fonction ne la relance pas", () => {
  const root = newRoot();
  const calls = [];
  const show = (name) => render(root, {
    tag: "p",
    props: { ref: name && ((element) => calls.push(`${name} ${element ? "élément" : "null"}`)) },
  });
  show(null);
  show("a");
  show("b");
  equal(calls.splice(0), ["a élément"]);
  show(null);
  equal(calls.splice(0), ["b null"], "la dernière fonction reçoit null");
  show("c");
  render(root, null);
  equal(calls, ["c élément", "c null"]);
});

test("ref : un enfant relance l'affichage avant l'appel prévu : une seule fois, ou jamais si elle est retirée", () => {
  const calls = [];
  const show = (root, name, children) => render(root, {
    tag: "p",
    props: { ref: name && ((element) => calls.push(`${name} ${element ? "élément" : "null"}`)) },
    children,
  });
  const mountThenShow = (nextName) => {
    const root = newRoot();
    class Child extends Component {
      didMount() {
        show(root, nextName, [{ tag: Child }]);
      }
      render() {
        return null;
      }
    }
    show(root, "a", [{ tag: Child }]);
    render(root, null);
    return calls.splice(0);
  };
  equal(mountThenShow("b"), ["b élément", "b null"], "gardée");
  equal(mountThenShow(null), [], "retirée");
});

test("champs : value et checked suivent l'état, pas l'attribut", () => {
  const root = newRoot();
  const view = (value, checked) => ({
    tag: "form",
    children: [{ tag: "input", props: { value } }, { tag: "input", props: { type: "checkbox", checked } }],
  });
  render(root, view("a", true));
  const [text, box] = root.firstChild.childNodes;
  equal([text.value, box.checked], ["a", true]);
  text.value = "tapé";
  box.checked = false;
  render(root, view("a", true));
  equal([text.value, box.checked], ["a", true], "l'état l'emporte");
  render(root, view(undefined, undefined));
  equal([text.value, box.checked], ["", false], "propriété retirée");
});
