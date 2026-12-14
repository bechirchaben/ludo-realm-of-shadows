// Composants : état, regroupement des rendus, cycle de vie, nettoyage, propTypes.

import { Component, generateStructure, render, unmount } from "../../src/framework.js";
import { contentOf, equal, fails, htmlOf, isTrue, newRoot, rendered, test, wait } from "../testTools.js";

test("cycle de vie : ordre des appels, avec un enfant", async () => {
  const log = [];
  const instances = {};
  class Watched extends Component {
    state = { count: 0 };
    constructor(props) {
      super(props);
      log.push(`${props.name} construit`);
      instances[props.name] = this;
    }
    didMount() {
      log.push(`${this.props.name} didMount`);
    }
    didUpdate(oldProps, oldState) {
      log.push(`${this.props.name} didUpdate ${oldState.count}→${this.state.count}`);
    }
    willUnmount() {
      log.push(`${this.props.name} willUnmount`);
    }
    render() {
      log.push(`${this.props.name} render`);
      return { tag: "div", children: [this.state.count, ...this.props.children] };
    }
  }
  const root = newRoot();
  const child = { tag: Watched, props: { name: "enfant" } };
  render(root, { tag: Watched, props: { name: "parent" }, children: [child] });
  const { parent, enfant } = instances;
  equal(log.splice(0), [
    "parent construit", "parent render", "enfant construit", "enfant render", "enfant didMount", "parent didMount",
  ], "montage");

  enfant.setState({ count: 1 });
  await rendered();
  equal(log.splice(0), ["enfant render", "enfant didUpdate 0→1"], "état de l'enfant");

  enfant.setState({ count: 2 });
  parent.setState({ count: 1 });
  await rendered();
  equal(log.splice(0), [
    "parent render", "enfant render", "enfant didUpdate 1→2", "parent didUpdate 0→1",
  ], "les deux : un seul rendu chacun, parent d'abord");
  equal(contentOf(root), "<div>1<div>2</div></div>");

  unmount(root);
  equal(log.splice(0), ["parent willUnmount", "enfant willUnmount"], "démontage");
  equal(root.childNodes.length, 0);
  parent.setState({ count: 9 });
  await rendered();
  equal(log, [], "setState après démontage");
  equal(parent.state.count, 1);
});

test("setState : fusionne, regroupe, accepte une fonction", async () => {
  let renders = 0;
  let counter;
  class Counter extends Component {
    state = { count: 0, name: "n" };
    render() {
      renders++;
      counter = this;
      return { tag: "p", children: [`${this.state.name}${this.state.count}`] };
    }
  }
  const root = newRoot();
  render(root, { tag: Counter });
  for (let i = 0; i < 10; i++) counter.setState((state) => ({ count: state.count + 1 }));
  equal(counter.state, { count: 10, name: "n" }, "état lisible tout de suite");
  equal(contentOf(root), "<p>n0</p>", "pas encore affiché");
  await rendered();
  equal(contentOf(root), "<p>n10</p>");
  equal(renders, 2, "un seul nouveau rendu pour 10 appels");
  await fails(() => counter.setState("texte"), "Counter.setState");
});

test("setState : dans didMount et après une action asynchrone", async () => {
  class Loader extends Component {
    state = { text: "attente" };
    async didMount() {
      this.setState({ text: "chargement" });
      await wait(5);
      this.setState({ text: "fini" });
    }
    render() {
      return { tag: "p", children: [this.state.text] };
    }
  }
  const root = newRoot();
  render(root, { tag: Loader });
  equal(contentOf(root), "<p>attente</p>");
  await rendered();
  equal(contentOf(root), "<p>chargement</p>");
  await wait(30);
  equal(contentOf(root), "<p>fini</p>");
});

test("composant qui n'affiche rien, puis autre chose : garde sa place", async () => {
  let toggle;
  class Toggle extends Component {
    state = { shown: null };
    render() {
      toggle = this;
      return this.state.shown;
    }
  }
  const Wrapper = () => ({ tag: Toggle });
  const view = (first) => ({ tag: "div", children: [first, { tag: Wrapper }, "c"] });
  const root = newRoot();
  render(root, view("a"));
  equal(contentOf(root), "<div>ac</div>");
  toggle.setState({ shown: { tag: "b" } });
  await rendered();
  equal(contentOf(root), "<div>a<b></b>c</div>");
  toggle.setState({ shown: "texte" });
  await rendered();
  equal(contentOf(root), "<div>atextec</div>");
  render(root, view(null));
  equal(contentOf(root), "<div>textec</div>", "puis rendu du parent");
});

test("nettoyage : minuteries, signal et ref au démontage", async () => {
  const calls = [];
  const target = new EventTarget();
  class Timed extends Component {
    didMount() {
      this.every(5, () => calls.push("every"));
      this.after(20, () => calls.push("after"));
      const cancel = this.after(1, () => calls.push("annulé"));
      cancel();
      target.addEventListener("ping", () => calls.push("ping"), { signal: this.signal });
    }
    render() {
      return { tag: "p", props: { ref: (element) => calls.push(element ? "ref" : "ref null") } };
    }
  }
  const root = newRoot();
  render(root, { tag: Timed });
  render(root, { tag: Timed });
  equal(calls, ["ref"], "ref appelée une seule fois");
  target.dispatchEvent(new Event("ping"));
  await wait(80);
  isTrue(calls.filter((call) => call === "every").length >= 2, "every se répète");
  equal(calls.filter((call) => call === "after").length, 1);
  equal(calls.includes("annulé"), false);
  render(root, null);
  equal(calls.at(-1), "ref null");
  const count = calls.length;
  target.dispatchEvent(new Event("ping"));
  await wait(30);
  equal(calls.length, count, "plus rien après le démontage");
});

test("propTypes : vérifiés à la création et à chaque changement", async () => {
  class Article extends Component {
    static propTypes = { title: "string", tags: { type: "array", properties: ["string"], optional: true } };
    render() {
      return { tag: "p", children: [this.props.title] };
    }
  }
  const root = newRoot();
  const show = (props) => render(root, { tag: Article, props });
  await fails(() => show({}), "Composant Article — title : type attendu string, reçu undefined.");
  await fails(() => show({ title: "a", tags: ["x", 2] }), "tags[1] : type attendu string, reçu number");
  show({ title: "a" });
  await fails(() => show({ title: 5 }), "Composant Article — title");
  equal(contentOf(root), "<p>a</p>", "l'ancien affichage reste");

  const Plain = ({ size }) => ({ tag: "p", children: [size] });
  Plain.propTypes = { size: "number" };
  await fails(() => render(newRoot(), { tag: Plain, props: { size: "1" } }), "Composant Plain — size");
});

test("constructeur qui oublie super(props) : les propriétés sont là", () => {
  class Forgetful extends Component {
    constructor() {
      super();
    }
    render() {
      return { tag: "p", children: [this.props.name] };
    }
  }
  equal(htmlOf(generateStructure({ tag: Forgetful, props: { name: "ok" } })), "<p>ok</p>");
});
