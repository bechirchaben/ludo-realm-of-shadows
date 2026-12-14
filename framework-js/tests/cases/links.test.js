// Liens des routeurs : les autres propriétés arrivent sur la balise <a>.

import { BrowserLink, HashLink, render } from "../../src/framework.js";
import { contentOf, equal, newRoot, test } from "../testTools.js";

test("liens : class, id, aria-current… transmis ; href gardé ; enfants ou title", () => {
  const root = newRoot();
  const props = { path: "/a", class: "menu", "aria-current": "page", href: "/pirate" };
  render(root, { tag: BrowserLink, props, children: ["Voir"] });
  equal(contentOf(root), '<a aria-current="page" class="menu" href="/a">Voir</a>');
  render(root, { tag: HashLink, props: { ...props, title: "Titre" } });
  equal(contentOf(root), '<a aria-current="page" class="menu" href="#/a">Titre</a>');
  render(root, BrowserLink({ path: "/a" }, ["Appel direct"]));
  equal(contentOf(root), '<a href="/a">Appel direct</a>');
});

test("BrowserLink : l'onClick de l'application est appelé en plus, et peut bloquer le lien", () => {
  const calls = [];
  const link = (onClick) => BrowserLink({ path: "/a", title: "A", onClick }).props;
  const click = { button: 0, ctrlKey: true, preventDefault: () => calls.push("bloqué par le lien") };
  link(() => calls.push("appli")).onClick(click);
  equal(calls.splice(0), ["appli"], "Ctrl + clic");
  link(() => {}).onClick({ ...click, ctrlKey: false, defaultPrevented: true });
  equal(calls, [], "déjà bloqué par l'application");
});

test("liens : onClick à false, null ou undefined veut dire « pas de gestionnaire »", () => {
  const click = { button: 0, ctrlKey: true };
  for (const onClick of [false, null, undefined]) {
    for (const Link of [BrowserLink, HashLink]) {
      const root = newRoot();
      render(root, { tag: Link, props: { path: "/a", title: "A", onClick } });
      equal(contentOf(root), `<a href="${Link === HashLink ? "#" : ""}/a">A</a>`);
    }
    BrowserLink({ path: "/a", title: "A", onClick }).props.onClick(click); // ne lève pas d'erreur
  }
});
