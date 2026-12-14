// Accueil de l'exemple : liste des pages, avec des liens utilisés comme composants.

import { BrowserLink } from "../components/BrowserRouter.js";

const PAGES = [
  { path: "/page1", title: "Tableau modifiable, DOM changé à la main" },
  { path: "/page1-class", title: "Tableau modifiable, composant avec état" },
  { path: "/articles/1", title: "Article chargé depuis le serveur" },
  { path: "/reserve", title: "Page réservée (renvoie ici)" },
  { path: "/nulle-part", title: "Page introuvable" },
];

export default function HomePage() {
  return {
    tag: "main",
    children: [
      { tag: "h1", children: ["Exemples du mini-framework"] },
      {
        tag: "ul",
        children: PAGES.map(({ path, title }) => ({
          tag: "li",
          key: path,
          children: [{ tag: BrowserLink, props: { path, title } }],
        })),
      },
    ],
  };
}
