// Une erreur dans un composant est signalée sans casser le reste.

import { Component, render, unmount } from "../../src/framework.js";
import { contentOf, equal, isTrue, newRoot, rendered, reportedError, test } from "../testTools.js";

test("didMount ou willUnmount en échec : les autres composants continuent", async () => {
  const log = [];
  class Broken extends Component {
    didMount() {
      throw new Error("didMount cassé");
    }
    willUnmount() {
      throw new Error("willUnmount cassé");
    }
    render() {
      return { tag: "p" };
    }
  }
  class Neighbour extends Component {
    didMount() {
      log.push("didMount");
    }
    willUnmount() {
      log.push("willUnmount");
    }
    render() {
      return { tag: "p" };
    }
  }
  const root = newRoot();
  const view = { tag: "div", children: [{ tag: Broken }, { tag: Neighbour }] };
  equal((await reportedError(() => render(root, view)))?.message, "didMount cassé");
  equal(log, ["didMount"]);
  equal((await reportedError(() => unmount(root)))?.message, "willUnmount cassé");
  equal(log, ["didMount", "willUnmount"]);
});

test("render en échec : l'ancien affichage reste, et peut repartir", async () => {
  let fragile;
  class Fragile extends Component {
    state = { isBroken: false, text: "un" };
    render() {
      fragile = this;
      if (this.state.isBroken) throw new Error("render cassé");
      return { tag: "p", children: [this.state.text] };
    }
  }
  const root = newRoot();
  render(root, { tag: Fragile });
  const error = await reportedError(() => fragile.setState({ isBroken: true, text: "deux" }));
  equal(error?.message, "render cassé");
  equal(contentOf(root), "<p>un</p>");
  fragile.setState({ isBroken: false });
  await rendered();
  equal(contentOf(root), "<p>deux</p>");
});

test("setState sans condition dans didUpdate : la boucle est arrêtée", async () => {
  let looping;
  class Looping extends Component {
    state = { count: 0 };
    didUpdate() {
      this.setState({ count: this.state.count + 1 });
    }
    render() {
      looping = this;
      return { tag: "p", children: [this.state.count] };
    }
  }
  const root = newRoot();
  render(root, { tag: Looping });
  const error = await reportedError(() => looping.setState({ count: 1 }));
  isTrue(error?.message.startsWith("Boucle de rendu (Looping)") === true, `message : ${error?.message}`);
  unmount(root);
});
