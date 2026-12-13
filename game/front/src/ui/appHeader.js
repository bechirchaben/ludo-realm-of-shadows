// En-tête commun à tous les écrans, et couleur du joueur pendant une partie.

import { CAMPS } from "../config/constants.js";

/**
 * Le nom du jeu est en anglais : lang="en" pour que les lecteurs d'écran le
 * prononcent correctement.
 * @param {object[]} extra structures ajoutées après le titre
 */
export function headerStructure(extra = []) {
  return {
    tag: "header",
    props: { class: "app__header" },
    children: [
      { tag: "h1", props: { class: "app__title", lang: "en" }, children: ["Ludo: Realm of Shadows"] },
      ...extra,
    ],
  };
}

/**
 * « Vous êtes Rouge », avec le même disque et le même anneau à motif que les
 * pions du camp. Caché tant que le camp n'est pas connu (chargement).
 */
export function identityStructure() {
  return {
    tag: "p",
    props: { class: "identity", hidden: "" },
    children: [
      { tag: "span", props: { class: "identity__mark", "aria-hidden": "true" } },
      { tag: "span", props: { class: "identity__text" } },
    ],
  };
}

/**
 * Donne à l'écran la couleur du camp du joueur : data-camp sur .app colore
 * l'en-tête (layout/_app.scss) et le fond de la page (base/_page.scss).
 * @param {HTMLElement} app élément .app de l'écran de partie
 * @param {string} campId
 */
export function showIdentity(app, campId) {
  const { label } = CAMPS.find((camp) => camp.id === campId);
  const identity = app.querySelector(".identity");
  app.dataset.camp = campId;
  identity.querySelector(".identity__text").textContent = `Vous êtes ${label}`;
  identity.hidden = false;
}

/** Titre de l'onglet du navigateur. */
export function setPageTitle(title) {
  document.title = `${title} – Ludo: Realm of Shadows`;
}
