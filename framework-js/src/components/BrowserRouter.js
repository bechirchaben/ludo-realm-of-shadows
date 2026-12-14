// Routeur fondé sur l'API History : des adresses ordinaires (/articles/12). Le
// serveur doit donner la même page HTML pour toutes ces adresses.

import startRouter from "../router/startRouter.js";

// pushState ne prévient personne : on émet donc notre propre événement.
const PUSH_EVENT = "pushstate";

/**
 * @param {Element} rootElement
 * @param {object} routes voir router/startRouter.js
 * @returns {{stop: () => void}}
 */
export default function BrowserRouter(rootElement, routes) {
  return startRouter(rootElement, routes, {
    name: "BrowserRouter",
    events: ["popstate", PUSH_EVENT],
    readPath: () => window.location.pathname,
    replacePath: (path) => window.history.replaceState({}, "", path),
  });
}

/** Change de page depuis le code, par exemple après un envoi réussi. */
export function navigate(path) {
  window.history.pushState({}, "", path);
  window.dispatchEvent(new Event(PUSH_EVENT));
}

/** Ctrl + clic, clic du milieu… : le navigateur ouvre un nouvel onglet. */
const opensElsewhere = (event) =>
  event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey;

/**
 * Lien interne. Contenu : ses enfants, ou le texte `title`. Les autres propriétés
 * (class, aria-current…) vont sur la balise <a>.
 * @param {{path: string, title?: string, onClick?: ((event: MouseEvent) => void)|false|null}} props
 */
export function BrowserLink({ path, title, onClick, children, ...others }, content = children ?? []) {
  return {
    tag: "a",
    props: {
      ...others,
      href: path,
      onClick: (event) => {
        if (onClick) onClick(event);
        if (event.defaultPrevented || others.target || opensElsewhere(event)) return;
        event.preventDefault();
        navigate(path);
      },
    },
    children: content.length > 0 ? content : [title],
  };
}

BrowserLink.propTypes = {
  path: "string",
  title: { type: "string", optional: true },
  onClick: { type: ["function", "boolean", "null"], optional: true },
};
