// Partie commune aux deux routeurs (components/BrowserRouter.js et HashRouter.js) :
// choisir la page de l'adresse, vérifier l'accès, l'afficher.

import render, { unmount } from "../core/render.js";
import { assertType } from "../utils/typeChecker.js";
import matchRoute from "./matchRoute.js";

// Au-delà, deux adresses se renvoient l'une à l'autre sans fin.
const MAX_REDIRECTS = 10;

const ROUTE_TYPES = {
  type: "object",
  properties: {
    page: "function",
    guard: { type: "function", optional: true },
    title: { type: "string", optional: true },
  },
};

/** Une route est une page, ou { page, guard, title } quand il faut plus. */
function readRoutes(routes, name) {
  assertType(routes, "object", name);
  if (!Object.hasOwn(routes, "*")) throw new TypeError(`${name} — la route "*" (page introuvable) manque.`);
  return Object.fromEntries(Object.entries(routes).map(([path, value]) => {
    const route = typeof value === "function" ? { page: value } : value;
    assertType(route, ROUTE_TYPES, `${name}, route ${path}`);
    return [path, route];
  }));
}

/**
 * Le lien cliqué a disparu avec l'ancienne page : sans cela, un lecteur d'écran
 * ne dirait rien et la touche Tab repartirait du haut du document. On ne touche
 * à rien si la nouvelle page a déjà placé le focus elle-même.
 */
function focusPageTitle(rootElement) {
  if (document.activeElement !== document.body) return;
  const title = rootElement.querySelector("h1");
  title?.setAttribute("tabindex", "-1");
  title?.focus();
}

/**
 * @param {Element} rootElement
 * @param {object} routes chemin → page, ou { page, guard, title }.
 *   guard({ path, params }) retourne true, ou l'adresse où renvoyer
 * @param {{
 *   name: string, events: string[],
 *   readPath: () => string, replacePath: (path: string) => void
 * }} address comment lire et remplacer l'adresse, et quand elle change
 * @returns {{stop: () => void}} stop : retire les écouteurs et la page affichée
 */
export default function startRouter(rootElement, routes, { name, events, readPath, replacePath }) {
  const pages = readRoutes(routes, name);
  const stopping = new AbortController();
  let shownPath = null;
  let isShowing = false;

  const endlessRedirects = () => new Error(`${name} — des pages se renvoient l'une à l'autre sans fin.`);

  /** Suit les renvois des gardes jusqu'à une page permise. */
  function findPage() {
    for (let redirects = 0; redirects <= MAX_REDIRECTS; redirects++) {
      const path = readPath();
      const { route, params } = matchRoute(pages, path);
      const access = route.guard ? route.guard({ path, params }) : true;
      if (access === true) return { route, path, params };
      assertType(access, "string", `${name}, garde de ${path} (true ou une adresse)`);
      replacePath(access);
    }
    throw endlessRedirects();
  }

  function showPage() {
    const { route, path, params } = findPage();
    shownPath = path;
    if (route.title) document.title = route.title;
    // key : une autre adresse est une autre page, même avec le même composant.
    // L'ancienne est donc toujours démontée (willUnmount, enfants compris).
    render(rootElement, { tag: route.page, key: path, props: { path, params } });
  }

  /** Une page peut en demander une autre pendant qu'elle s'affiche (navigate). */
  function showUntilStable() {
    for (let redirects = 0; redirects <= MAX_REDIRECTS; redirects++) {
      showPage();
      if (stopping.signal.aborted || readPath() === shownPath) return;
    }
    throw endlessRedirects();
  }

  function handleChange() {
    if (isShowing) return; // showUntilStable est en cours et verra la nouvelle adresse
    const previousPath = shownPath;
    isShowing = true;
    try {
      showUntilStable();
    } finally {
      isShowing = false;
    }
    // Rien au premier affichage, ni pour un lien vers une section (#section).
    if (previousPath !== null && shownPath !== previousPath) focusPageTitle(rootElement);
  }

  handleChange();
  for (const event of events) window.addEventListener(event, handleChange, { signal: stopping.signal });

  return {
    stop() {
      stopping.abort();
      unmount(rootElement);
    },
  };
}
