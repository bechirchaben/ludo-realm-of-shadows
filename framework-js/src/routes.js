// Pages de l'exemple : adresse → page, ou { page, guard, title }.

import ArticlePage from "./views/ArticlePage.js";
import HomePage from "./views/HomePage.js";
import Page1Class from "./views/Page1Class.js";
import Page1Struct from "./views/Page1Struct.js";
import Page404 from "./views/Page404Struct.js";

export default {
  "/": { page: HomePage, title: "Exemples du mini-framework" },
  "/page1": { page: Page1Struct, title: "Tableau sans état" },
  "/page1-class": { page: Page1Class, title: "Tableau avec état" },
  "/articles/:id": { page: ArticlePage, title: "Article" },
  // Garde : sans clé dans ce navigateur, on est renvoyé à l'accueil.
  "/reserve": {
    page: () => ({ tag: "h1", children: ["Page réservée"] }),
    guard: () => localStorage.getItem("acces") === "oui" || "/",
    title: "Page réservée",
  },
  "*": { page: Page404, title: "Page introuvable" },
};
