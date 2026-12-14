// Les deux routeurs, avec le vrai historique du navigateur.

import {
  BrowserLink, BrowserRouter, Component, HashLink, HashRouter, navigate, navigateHash,
} from "../../src/framework.js";
import { equal, fails, isTrue, test, wait } from "../testTools.js";
import { onStage } from "./stage.js";

const log = [];
let isAllowed = false;

class Child extends Component {
  willUnmount() {
    log.push("enfant parti");
  }
  render() {
    return { tag: "i" };
  }
}

/** Pages communes aux deux essais ; `Link` est le lien du routeur essayé. */
function routesWith(Link) {
  class Article extends Component {
    willUnmount() {
      log.push(`article ${this.props.params.id} parti`);
    }
    render() {
      return { tag: "article", children: [{ tag: "h1", children: [`Article ${this.props.params.id}`] }, { tag: Child }] };
    }
  }
  const Home = () => ({
    tag: "main",
    children: [{ tag: "h1", children: ["Accueil"] }, { tag: Link, props: { path: "/articles/7" }, children: ["Lire"] }],
  });
  return {
    "/": { page: Home, title: "Accueil" },
    "/articles/:id": Article,
    "/reserve": { page: () => "réservé", guard: () => isAllowed || "/" },
    "*": ({ path }) => `introuvable : ${path}`,
  };
}

/** Même scénario pour les deux routeurs. */
async function checkRouter(root, { Router, Link, go, readPath }) {
  log.length = 0;
  isAllowed = false;
  go("/");
  await wait(20);
  const router = Router(root, routesWith(Link));
  equal([root.querySelector("h1").textContent, document.title], ["Accueil", "Accueil"]);

  root.querySelector("a").click();
  await wait(20);
  equal([readPath(), root.textContent], ["/articles/7", "Article 7"], "lien et paramètre");
  isTrue(document.activeElement === root.querySelector("h1"), "focus sur le titre de la nouvelle page");

  go("/articles/8");
  await wait(20);
  equal(root.textContent, "Article 8", "navigation depuis le code");
  equal(log.splice(0), ["article 7 parti", "enfant parti"], "ancienne page démontée");

  window.history.back();
  await wait(100);
  equal(root.textContent, "Article 7", "bouton Précédent");

  go("/reserve");
  await wait(20);
  equal([readPath(), root.querySelector("h1")?.textContent], ["/", "Accueil"], "garde : renvoi");
  isAllowed = true;
  go("/reserve");
  await wait(20);
  equal(root.textContent, "réservé", "garde : accès permis");

  go("/nulle/part");
  await wait(20);
  equal(root.textContent, "introuvable : /nulle/part");

  router.stop();
  equal(root.childNodes.length, 0, "arrêt : page retirée");
  go("/articles/9");
  await wait(20);
  equal(root.childNodes.length, 0, "arrêt : plus d'écoute");
}

test("BrowserRouter : liens, paramètres, garde, 404, historique, arrêt", () =>
  onStage((root) =>
    checkRouter(root, {
      Router: BrowserRouter, Link: BrowserLink, go: navigate, readPath: () => window.location.pathname,
    })));

test("HashRouter : liens, paramètres, garde, 404, historique, arrêt", () =>
  onStage((root) =>
    checkRouter(root, {
      Router: HashRouter, Link: HashLink, go: navigateHash, readPath: () => window.location.hash.slice(1),
    })));

/** Page qui renvoie ailleurs dès son apparition, ou dès sa création. */
function redirecting(go, isEarly) {
  return class Redirecting extends Component {
    constructor(props) {
      super(props);
      if (isEarly) go("/connexion");
    }
    didMount() {
      if (!isEarly) go("/connexion");
    }
    render() {
      return { tag: "h1", children: ["Départ"] };
    }
  };
}

const titled = (text) => () => ({ tag: "h1", children: [text] });

async function checkRedirects(root, { Router, go, readPath }) {
  for (const isEarly of [false, true]) {
    go("/depart");
    await wait(20);
    document.activeElement.blur();
    const routes = { "/": titled("Accueil"), "/depart": redirecting(go, isEarly), "/connexion": titled("Connexion"), "*": titled("404") };
    const router = Router(root, routes);
    await wait(20);
    const shown = () => [readPath(), root.textContent];
    equal(shown(), ["/connexion", "Connexion"], "premier affichage");
    isTrue(document.activeElement === document.body, "premier affichage : focus laissé en place");
    go("/");
    await wait(20);
    go("/depart");
    await wait(20);
    equal(shown(), ["/connexion", "Connexion"], "ensuite");
    isTrue(document.activeElement === root.querySelector("h1"), "focus sur le titre");
    go("/");
    await wait(20);
    isTrue(document.activeElement === root.querySelector("h1"), "focus sur le titre au retour");
    equal(root.textContent, "Accueil");
    router.stop();
  }
}

test("BrowserRouter : une page qui renvoie ailleurs pendant son affichage", () =>
  onStage((root) =>
    checkRedirects(root, { Router: BrowserRouter, go: navigate, readPath: () => window.location.pathname })));

test("HashRouter : une page qui renvoie ailleurs pendant son affichage", () =>
  onStage((root) =>
    checkRedirects(root, { Router: HashRouter, go: navigateHash, readPath: () => window.location.hash.slice(1) })));

test("routeurs : arrêt demandé par une page qui renvoie ailleurs", () =>
  onStage((root) => {
    let router;
    class Leaving extends Component {
      didMount() {
        navigate("/connexion");
        router.stop();
      }
      render() {
        return null;
      }
    }
    navigate("/");
    router = BrowserRouter(root, { "/": titled("Accueil"), "/depart": Leaving, "*": titled("404") });
    navigate("/depart");
    equal(root.childNodes.length, 0);
  }));

test("routeurs : deux pages qui se renvoient l'une à l'autre, message clair", () =>
  onStage(async (root) => {
    const bounce = (path) => class Bounce extends Component {
      didMount() {
        navigate(path);
      }
      render() {
        return null;
      }
    };
    navigate("/a");
    await fails(() => BrowserRouter(root, { "/a": bounce("/b"), "/b": bounce("/a"), "*": titled("404") }), "sans fin");
  }));

test("BrowserLink : Ctrl + clic est laissé au navigateur", () => {
  const { onClick } = BrowserLink({ path: "/ailleurs", title: "Ailleurs" }).props;
  const before = window.location.pathname;
  const click = new MouseEvent("click", { ctrlKey: true, cancelable: true });
  onClick(click);
  equal([click.defaultPrevented, window.location.pathname], [false, before]);
});

test("routeurs : routes mal écrites ou gardes en boucle, message clair", () =>
  onStage(async (root) => {
    await fails(() => BrowserRouter(root, {}), 'la route "*"');
    await fails(() => BrowserRouter(root, { "*": { page: "texte" } }), "route * — page : type attendu function");
    const page = () => null;
    await fails(() => BrowserRouter(root, { "*": { page, guard: () => "/ailleurs" } }), "sans fin");
    await fails(() => BrowserRouter(root, { "*": { page, guard: () => undefined } }), "true ou une adresse");
  }));
