// Point d'entrée de l'interface du jeu : affiche l'application dans la page.
// Aucune logique ici : tout est dans les modules importés.
//
// Le framework et l'application sont chargés par un import dynamique : si un
// module manque ou ne se charge pas (erreur réseau), on affiche un message au
// lieu d'un écran vide.

const root = document.getElementById("root");

function showLoadError(error) {
  root.setAttribute("role", "alert");
  root.textContent = "Le jeu n'a pas pu s'afficher. Rechargez la page ; "
    + "si le problème continue, prévenez l'équipe.";
  console.error(error);
}

Promise.all([import("../../../framework-js/src/framework.js"), import("./ui/app.js")])
  .then(([{ render, unmount }, { App }]) => {
    /** Un écran ne peut pas s'afficher : l'application est arrêtée avant le message. */
    function onFatalError(error) {
      unmount(root);
      showLoadError(error);
    }
    render(root, { tag: App, props: { onFatalError } });
  })
  .catch(showLoadError);
