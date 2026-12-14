// Après un rendu en échec : l'affichage reste cohérent, et repart avec des
// données correctes.

import { Component, createStore, followStore, render, unmount } from "../../src/framework.js";
import {
  contentOf, equal, fails, isTrue, newRoot, randomFrom, rendered, reportedError, test, wait,
} from "../testTools.js";

const Row = ({ name }) => ({ tag: "li", children: [name] });
Row.propTypes = { name: "string" };

/** Composant qui note son arrivée et son départ dans `log`. */
const watched = (log) =>
  class Watched extends Component {
    didMount() {
      log.push(`${this.props.name} arrive`);
    }
    willUnmount() {
      log.push(`${this.props.name} part`);
    }
    render() {
      return { tag: "b", children: [this.props.name] };
    }
  };

test("reprise : une donnée fausse puis bonne, sans élément en double", async () => {
  let app;
  class App extends Component {
    state = { isLoading: true, rows: ["a"] };
    render() {
      app = this;
      const { isLoading, rows } = this.state;
      const status = isLoading ? { tag: "p", children: ["Chargement"] } : { tag: "ul", children: ["ok"] };
      return { tag: "div", children: [status, rows.map((name) => ({ tag: Row, props: { name } }))] };
    }
  }
  const root = newRoot();
  render(root, { tag: App });
  const error = await reportedError(() => app.setState({ isLoading: false, rows: [null] }));
  equal(error?.message, "Composant Row — name : type attendu string, reçu null.");
  equal(contentOf(root), "<div><ul>ok</ul><li>a</li></div>", "le reste est à jour, la ligne fautive ne change pas");
  app.setState({ rows: ["b"] });
  await rendered();
  equal(contentOf(root), "<div><ul>ok</ul><li>b</li></div>");
});

test("reprise : un composant remplacé part une seule fois, son remplaçant arrive une fois", async () => {
  const log = [];
  const Watched = watched(log);
  const view = (key, name) => ({
    tag: "div",
    children: [{ tag: Watched, key, props: { name: key } }, { tag: Row, key: "ligne", props: { name } }],
  });
  const root = newRoot();
  render(root, view("a", "x"));
  await fails(() => render(root, view("b", 5)), "Composant Row — name");
  equal(contentOf(root), "<div><b>b</b><li>x</li></div>");
  render(root, view("b", "y"));
  unmount(root);
  equal(log, ["a arrive", "a part", "b arrive", "b part"]);
});

test("reprise : attributs et champs ne restent pas bloqués sur une ancienne valeur", async () => {
  const view = (value, name) => ({
    tag: "form",
    props: { class: value },
    children: [{ tag: "input", props: { value, title: value } }, { tag: Row, props: { name } }],
  });
  const root = newRoot();
  render(root, view("a", "x"));
  await fails(() => render(root, view("b", 5)), "Composant Row");
  render(root, view("a", "y"));
  equal(root.firstChild.getAttribute("class"), "a");
  equal([root.firstChild.firstChild.value, root.firstChild.firstChild.getAttribute("title")], ["a", "a"]);
});

test("reprise : un attribut refusé ne laisse pas les autres à moitié changés", async () => {
  const root = newRoot();
  render(root, { tag: "a", props: { title: "un", href: "/a" } });
  await fails(() => render(root, { tag: "a", props: { title: "deux", href: "javascript:1" } }), "javascript:");
  equal(contentOf(root), '<a href="/a" title="un"></a>');
  render(root, { tag: "a", props: { title: "un", href: "/b" } });
  equal(contentOf(root), '<a href="/b" title="un"></a>');
});

test("reprise : deux enfants de même clé, puis une liste correcte", async () => {
  const view = (keys) => ({ tag: "ul", children: keys.map((key) => ({ tag: "li", key, children: [key] })) });
  const root = newRoot();
  render(root, view(["a", "b"]));
  await fails(() => render(root, view(["a", "a"])), "même key");
  render(root, view(["b", "a"]));
  equal(contentOf(root), "<ul><li>b</li><li>a</li></ul>");
});

test("rendu en échec : les composants créés pour rien sont arrêtés", async () => {
  const log = [];
  const store = createStore({ count: 0 });
  let ticks = 0;
  let selections = 0;
  class Started extends Component {
    constructor(props) {
      super(props);
      this.every(5, () => ticks++);
      followStore(this, store, ({ count }) => {
        selections++;
        return { count };
      });
    }
    didMount() {
      log.push("didMount");
    }
    willUnmount() {
      log.push("willUnmount");
    }
    render() {
      return { tag: "p", props: { ref: () => log.push("ref") }, children: this.props.children };
    }
  }
  const bad = { tag: Row, props: { name: 5 } };
  const root = newRoot();
  // Premier affichage, élément ajouté, élément remplacé : trois façons de créer.
  await fails(() => render(root, { tag: "div", children: [{ tag: Started }, bad] }), "Composant Row");
  equal(root.childNodes.length, 0);
  render(root, { tag: "div" });
  await fails(() => render(root, { tag: "div", children: [{ tag: Started, children: [bad] }] }), "Composant Row");
  await fails(() => render(root, { tag: Started, children: [{ tag: "i" }, bad] }), "Composant Row");
  equal(contentOf(root), "<div></div>");
  equal(log, [], "jamais affichés : ni didMount, ni ref, ni willUnmount");
  const count = selections;
  store.setState({ count: 1 });
  await wait(40);
  equal([ticks, selections], [0, count], "minuteries et abonnements arrêtés");
});

test("rendu en échec : didMount et didUpdate pour ce qui est affiché quand même", async () => {
  const log = [];
  const Watched = watched(log);
  let parent;
  class Parent extends Component {
    state = { name: "x" };
    didUpdate(oldProps, oldState) {
      log.push(`parent ${oldState.name}→${this.state.name}`);
    }
    render() {
      parent = this;
      const { name } = this.state;
      return { tag: "div", children: [{ tag: Row, props: { name } }, name === 5 && { tag: Watched, props: { name: "voisin" } }] };
    }
  }
  const root = newRoot();
  render(root, { tag: Parent });
  isTrue((await reportedError(() => parent.setState({ name: 5 }))) !== null, "erreur signalée");
  equal(contentOf(root), "<div><li>x</li><b>voisin</b></div>");
  equal(log, ["voisin arrive", "parent x→5"]);
});

test("500 rendus au hasard, avec des pannes : le rendu correct suivant répare tout", () => {
  const random = randomFrom(7);
  const present = new Map(); // nom → nombre d'exemplaires affichés
  const count = (name, change) => present.set(name, (present.get(name) ?? 0) + change);
  class Item extends Component {
    didMount() {
      count(this.name = this.props.name, 1);
    }
    willUnmount() {
      count(this.name, -1);
    }
    render() {
      if (this.props.isBroken) throw new Error("panne");
      return { tag: this.props.tag, props: { title: this.props.tag }, children: this.props.children };
    }
  }
  const randomItems = (canBreak, depth = 0) =>
    [..."abcdef"].filter(() => random(2) === 0).sort(() => random(3) - 1).map((name) => ({
      tag: Item,
      key: name,
      props: { name: `${depth}${name}`, tag: ["p", "b", "i"][random(3)], isBroken: canBreak && random(6) === 0 },
      children: depth < 2 ? randomItems(canBreak, depth + 1) : ["fin"],
    }));
  const names = (items) => items.flatMap((item) => (item.props ? [item.props.name, ...names(item.children)] : []));

  const root = newRoot();
  let breakdowns = 0;
  for (let round = 0; round < 500; round++) {
    try {
      render(root, { tag: "div", children: randomItems(true) });
    } catch {
      breakdowns++;
    }
    const items = randomItems(false);
    render(root, { tag: "div", children: items });
    const shown = [...present].flatMap(([name, total]) => Array(total).fill(name)).sort();
    equal(shown, names(items).sort(), `tour ${round}, composants présents`);
    const fresh = newRoot();
    render(fresh, { tag: "div", children: items });
    equal(contentOf(root), contentOf(fresh), `tour ${round}`);
    unmount(fresh);
  }
  isTrue(breakdowns > 100, `assez de pannes pour que l'essai ait un sens (${breakdowns})`);
  unmount(root);
});

test("premier affichage : un enfant change l'état de son parent pendant sa création", async () => {
  const store = createStore({ count: 0 });
  class Child extends Component {
    constructor(props) {
      super(props);
      store.setState({ count: 1 });
      props.onReady();
    }
    render() {
      return { tag: "i" };
    }
  }
  class Parent extends Component {
    constructor(props) {
      super(props);
      this.state = { isReady: false };
      followStore(this, store);
    }
    onReady = () => this.setState({ isReady: true });
    render() {
      const { count, isReady } = this.state;
      return { tag: "p", children: [`${count} ${isReady}`, { tag: Child, props: { onReady: this.onReady } }] };
    }
  }
  const root = newRoot();
  render(root, { tag: Parent });
  await rendered();
  equal(contentOf(root), "<p>1 true<i></i></p>");
});

test("setState sous condition dans render() : pris en compte dès le premier affichage", async () => {
  class Bounded extends Component {
    state = { value: 5 };
    render() {
      const { value } = this.state;
      if (value > this.props.max) this.setState({ value: this.props.max });
      return { tag: "p", children: [value] };
    }
  }
  const root = newRoot();
  render(root, { tag: Bounded, props: { max: 3 } });
  await rendered();
  equal(contentOf(root), "<p>3</p>");
});
