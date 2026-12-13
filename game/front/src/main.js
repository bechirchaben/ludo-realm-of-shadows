// Point d'entrée de l'interface du jeu : démarre l'application dans la page.
// Aucune logique ici : tout est dans les modules importés.
//
// L'application est chargée par un import dynamique : si un module manque ou ne
// se charge pas (erreur réseau), on affiche un message au lieu d'un écran vide.

const root = document.getElementById("root");

function showLoadError(error) {
  root.setAttribute("role", "alert");
  root.textContent = "Le jeu n'a pas pu s'afficher. Rechargez la page ; "
    + "si le problème continue, prévenez l'équipe.";
  console.error(error);
}

import("./ui/app.js")
  .then(({ startApp }) => startApp(root, { onFatalError: showLoadError }))
  .catch(showLoadError);
