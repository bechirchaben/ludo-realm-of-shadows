// Briques des aides repliables (players/traitsHelp.js, night/nightHelp.js,
// cards/cardsHelp.js) : même présentation pour toutes (components/_traits.scss).
//
// <details> s'ouvre au clavier et dit son état aux lecteurs d'écran, sans code. Il est
// fermé au départ ; le framework ne touche pas à `open`, il reste donc comme on l'a laissé.

/**
 * Une ligne : son image (décorative), le nom en gras, puis le texte.
 * @param {{image: object, name: string, text: string, key?: string}} line key : le nom par défaut
 */
const helpLine = ({ image, name, text, key = name }) => ({
  tag: "li",
  key,
  props: { class: "traits__line" },
  children: [
    image,
    { tag: "p", props: { class: "traits__text" }, children: [{ tag: "strong", children: [name] }, `\u00a0: ${text}`] },
  ],
});

/** Une liste d'images, de noms et de phrases. */
export const helpList = (lines) => ({ tag: "ul", props: { class: "traits__list" }, children: lines.map(helpLine) });

/** Une remarque sous la liste. */
export const helpNote = (text) => ({ tag: "p", props: { class: "traits__text traits__note" }, children: [text] });

/** L'aide repliable : son titre (summary), puis son contenu. */
export const helpDetails = (id, title, children) => ({
  tag: "details",
  props: { id, class: "traits" },
  children: [{ tag: "summary", props: { class: "traits__title" }, children: [title] }, ...children],
});
