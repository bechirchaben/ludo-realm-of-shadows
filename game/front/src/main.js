// Point d'entrée de l'interface du jeu : affiche l'écran du plateau et lui
// donne sa source de lancers de dé. Aucune logique ici : tout est dans les
// modules importés.
//
// DÉMONSTRATION : la source des lancers est demoRollSource.js, en attendant le
// serveur (POST /api/games/{id}/actions, docs/api.md). Pour passer au vrai dé,
// tiré par le serveur, on ne remplacera que cette source.
//
// L'écran est chargé par un import dynamique : si un module manque ou ne se
// charge pas (erreur réseau), on affiche un message au lieu d'un écran vide.

const root = document.getElementById("root");

function showLoadError(error) {
  root.setAttribute("role", "alert");
  root.textContent = "Le plateau n'a pas pu s'afficher. Rechargez la page ; "
    + "si le problème continue, prévenez l'équipe.";
  console.error(error);
}

Promise.all([import("./ui/boardScreen.js"), import("./dice/demoRollSource.js")])
  .then(([{ mountBoardScreen }, { createDemoRollSource }]) =>
    mountBoardScreen(root, { rollSource: createDemoRollSource() })
  )
  .catch(showLoadError);
