// En-tête commun à tous les écrans, et nom du camp du joueur pendant une partie.

import { CAMPS } from "../config/constants.js";

/**
 * Composant. Le nom du jeu est en anglais : lang="en" pour que les lecteurs
 * d'écran le prononcent correctement.
 * @param {object[]} children structures ajoutées après le titre
 */
export function AppHeader(props, children) {
  return {
    tag: "header",
    props: { class: "app__header" },
    children: [
      { tag: "h1", props: { class: "app__title", lang: "en" }, children: ["Ludo: Realm of Shadows"] },
      ...children,
    ],
  };
}

/**
 * Composant : « Vous êtes Rouge », avec le même disque et le même anneau à motif que
 * les pions du camp. Caché tant que le camp n'est pas connu (chargement).
 * @param {{campId: string|null}} props
 */
export function Identity({ campId }) {
  const camp = CAMPS.find(({ id }) => id === campId);
  return {
    tag: "p",
    props: { class: "identity", hidden: !camp },
    children: [
      { tag: "span", props: { class: "identity__mark", "aria-hidden": "true" } },
      { tag: "span", props: { class: "identity__text" }, children: [camp && `Vous êtes ${camp.label}`] },
    ],
  };
}

/** Titre de l'onglet du navigateur. */
export function setPageTitle(title) {
  document.title = `${title} – Ludo: Realm of Shadows`;
}
