import matchRoute from "../../src/router/matchRoute.js";
import { equal, test } from "../testTools.js";

const ROUTES = {
  "/": "accueil",
  "/articles/:id": "article",
  "/articles/new": "nouvel article",
  "/articles/:id/comments/:commentId": "commentaire",
  "/été": "été",
  "*": "introuvable",
};

const find = (path) => {
  const { route, params } = matchRoute(ROUTES, path);
  return [route, params];
};

test("routes : adresse exacte, paramètres, page introuvable", () => {
  equal(find("/"), ["accueil", {}]);
  equal(find(""), ["accueil", {}], "hash vide");
  equal(find("/articles/12"), ["article", { id: "12" }]);
  equal(find("/articles/12/"), ["article", { id: "12" }], "barre finale");
  equal(find("/articles/new"), ["nouvel article", {}], "l'exacte passe avant");
  equal(find("/articles/12/comments/3"), ["commentaire", { id: "12", commentId: "3" }]);
  equal(find("/articles"), ["introuvable", {}]);
  equal(find("/constructor"), ["introuvable", {}]);
});

test("routes : adresses encodées", () => {
  equal(find("/%C3%A9t%C3%A9"), ["été", {}]);
  equal(find("/articles/a%20b%2Fc"), ["article", { id: "a b/c" }]);
  equal(find("/articles/100%"), ["article", { id: "100%" }], "mal encodée");
});
