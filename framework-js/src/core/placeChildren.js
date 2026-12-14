/**
 * Range les enfants d'un élément dans l'ordre voulu, en déplaçant le moins
 * possible : on avance dans la page et dans la liste en même temps, et on ne
 * touche pas à un élément déjà à sa place. Aucun n'est recréé.
 *
 * @param {Element} parent
 * @param {Node[]} doms enfants dans l'ordre voulu, nouveaux ou déjà présents
 */
export default function placeChildren(parent, doms) {
  let current = parent.firstChild;
  for (const dom of doms) {
    // Déplacer l'élément qui a le focus le lui ferait perdre : à la place, ce
    // sont ceux qui le précèdent qui passent à la fin, pour être rangés ensuite.
    const isInPlace = dom.parentNode === parent; // l'application a pu le déplacer ailleurs
    if (dom !== current && isInPlace && dom.contains(document.activeElement)) {
      while (current !== dom) {
        const following = current.nextSibling;
        parent.appendChild(current);
        current = following;
      }
    }
    if (dom === current) current = current.nextSibling;
    else parent.insertBefore(dom, current);
  }
}
