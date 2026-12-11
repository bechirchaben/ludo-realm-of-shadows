// Point d'entrée de l'interface du jeu : affiche l'écran du plateau.
// Aucune logique ici : tout est dans les modules importés.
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

import("./ui/boardScreen.js")
  .then(({ mountBoardScreen }) => mountBoardScreen(root))
  .catch(showLoadError);
