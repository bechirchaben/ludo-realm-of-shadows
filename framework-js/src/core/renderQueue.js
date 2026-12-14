// File des composants à afficher de nouveau.
//
// setState ne redessine pas tout de suite : il inscrit le composant ici. Le rendu
// se fait dans une « microtâche », juste après la fin du code en cours. Dix
// setState d'affilée ne donnent donc qu'un seul rendu.

import runSafely from "../utils/runSafely.js";

// Au-delà, c'est une boucle : render() ou didUpdate appelle setState à chaque
// fois. Sans cette limite, l'onglet serait bloqué sans aucun message.
const MAX_ROUNDS = 50;

const waiting = new Set();
let isPlanned = false;

export function scheduleRender(component) {
  waiting.add(component);
  if (isPlanned) return;
  isPlanned = true;
  queueMicrotask(renderWaiting);
}

/** Le composant vient d'être affiché par son parent, ou n'existe plus. */
export function cancelRender(component) {
  waiting.delete(component);
}

function renderWaiting() {
  for (let round = 0; waiting.size > 0 && round < MAX_ROUNDS; round++) {
    // Parents d'abord (créés avant leurs enfants) : le rendu d'un parent met
    // aussi ses enfants à jour, ou retire ceux qui ne servent plus.
    const components = [...waiting].sort((a, b) => a._internal.order - b._internal.order);
    for (const component of components) {
      if (waiting.delete(component)) runSafely(() => component._internal.refresh?.());
    }
  }
  isPlanned = false;
  if (waiting.size > 0) {
    const names = [...waiting].map((component) => component.constructor.name).join(", ");
    waiting.clear();
    throw new Error(`Boucle de rendu (${names}) : setState est appelé sans condition dans render ou didUpdate.`);
  }
}
