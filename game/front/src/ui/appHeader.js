// En-tête commun à tous les écrans. Le nom du jeu est en anglais : lang="en"
// pour que les lecteurs d'écran le prononcent correctement.
export function headerStructure() {
  return {
    tag: "header",
    props: { class: "app__header" },
    children: [
      { tag: "h1", props: { class: "app__title", lang: "en" }, children: ["Ludo: Realm of Shadows"] },
    ],
  };
}

/** Titre de l'onglet du navigateur. */
export function setPageTitle(title) {
  document.title = `${title} – Ludo: Realm of Shadows`;
}
