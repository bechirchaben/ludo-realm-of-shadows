// État partagé (store) et avancement des demandes au serveur (loadData).

import {
  Component, createStore, FAILURE, followStore, loadData, LOADING, render, SUCCESS, unmount,
} from "../../src/framework.js";
import { contentOf, equal, fails, newRoot, rendered, test, wait } from "../testTools.js";

test("store : lire, changer, s'abonner, se désabonner", async () => {
  const store = createStore({ count: 0, name: "n" });
  const seen = [];
  const stop = store.subscribe((state) => seen.push(state.count));
  store.setState({ count: 1 });
  store.setState((state) => ({ count: state.count + 1 }));
  equal(store.getState(), { count: 2, name: "n" });
  stop();
  store.setState({ count: 3 });
  equal(seen, [1, 2]);
  const controller = new AbortController();
  store.subscribe(() => seen.push("signal"), { signal: controller.signal });
  controller.abort();
  store.setState({ count: 4 });
  equal(seen, [1, 2], "désabonné par le signal");
  await fails(() => createStore("texte"), "createStore");
});

test("followStore : affiché, suivi, sans rendu inutile, désabonné au démontage", async () => {
  const store = createStore({ user: "Ada", clock: 0 });
  let selections = 0;
  let renders = 0;
  const select = ({ user }) => {
    selections++;
    return { user };
  };
  class Header extends Component {
    constructor(props) {
      super(props);
      followStore(this, store, select);
    }
    render() {
      renders++;
      return { tag: "p", children: [this.state.user] };
    }
  }
  const root = newRoot();
  render(root, { tag: Header });
  equal(contentOf(root), "<p>Ada</p>", "dès le premier rendu");
  store.setState({ clock: 1 });
  await rendered();
  equal(renders, 1, "valeur non utilisée : pas de rendu");
  store.setState({ user: "Alan" });
  await rendered();
  equal(contentOf(root), "<p>Alan</p>");
  unmount(root);
  const count = selections;
  store.setState({ user: "Grace" });
  equal(selections, count, "désabonné");
});

/** Affiche un composant qui charge `load` ; `seen` retient tous ses états. */
function showLoader(load) {
  const root = newRoot();
  const loader = { root, seen: [], component: null };
  class Loader extends Component {
    state = { item: null };
    didMount() {
      loader.component = this;
      loadData(this, "item", load);
    }
    render() {
      const { item } = this.state;
      if (item) loader.seen.push([item.status, item.data, item.error?.message ?? null]);
      return null;
    }
  }
  render(root, { tag: Loader });
  return loader;
}

test("loadData : chargement puis réussite ; la réponse reste pendant le suivant", async () => {
  const { seen, component } = showLoader(async () => "un");
  await wait(5);
  loadData(component, "item", async () => "deux");
  await wait(5);
  equal(seen, [[LOADING, null, null], [SUCCESS, "un", null], [LOADING, "un", null], [SUCCESS, "deux", null]]);
});

test("loadData : échec", async () => {
  const { seen } = showLoader(async () => {
    await wait(1);
    throw new Error("panne");
  });
  await wait(20);
  equal(seen, [[LOADING, null, null], [FAILURE, null, "panne"]]);
});

test("loadData : une réponse en retard ne remplace pas la suivante", async () => {
  const signals = [];
  const { seen, component } = showLoader(async (signal) => {
    signals.push(signal);
    await wait(20);
    return "lente";
  });
  loadData(component, "item", async () => "rapide");
  await wait(50);
  equal(signals[0].aborted, true, "première annulée");
  equal(seen.at(-1), [SUCCESS, "rapide", null]);
});

test("loadData : le démontage annule la demande", async () => {
  let received;
  const { root, seen } = showLoader(async (signal) => {
    received = signal;
    await wait(10);
    return "trop tard";
  });
  await rendered();
  unmount(root);
  equal(received.aborted, true);
  await wait(30);
  equal(seen, [[LOADING, null, null]]);
});
