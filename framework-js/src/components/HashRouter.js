// Routeur fondé sur la fin de l'adresse (#/articles/12). Le serveur ne la voit
// jamais : aucune configuration n'est nécessaire.

import startRouter from "../router/startRouter.js";

/** "#/articles/12?tri=date" → "/articles/12" */
const readPath = () => window.location.hash.slice(1).split("?")[0];

/**
 * @param {Element} rootElement
 * @param {object} routes voir router/startRouter.js
 * @returns {{stop: () => void}}
 */
export default function HashRouter(rootElement, routes) {
  return startRouter(rootElement, routes, {
    name: "HashRouter",
    events: ["hashchange"],
    readPath,
    replacePath: (path) => window.history.replaceState({}, "", `#${path}`),
  });
}

/** Change de page depuis le code. */
export function navigateHash(path) {
  window.location.hash = path;
}

/**
 * Lien interne : le navigateur change l'adresse tout seul. Contenu : ses
 * enfants, ou le texte `title`. Les autres propriétés (class, aria-current…) vont
 * sur la balise <a>.
 * @param {{path: string, title?: string}} props
 */
export function HashLink({ path, title, children, ...others }, content = children ?? []) {
  return {
    tag: "a",
    props: { ...others, href: `#${path}` },
    children: content.length > 0 ? content : [title],
  };
}

HashLink.propTypes = { path: "string", title: { type: "string", optional: true } };
