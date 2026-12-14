// Glissement d'un personnage, de son ancienne position à la nouvelle. Au moment
// d'animer, il est déjà dans sa nouvelle case : on le fait partir d'où on le voyait,
// et l'animation le ramène à sa place. Si elle est coupée, il est au bon endroit.

/**
 * @param {Element} element personnage, dans sa nouvelle case
 * @param {DOMRect} from sa position à l'écran avant de changer de case
 * @param {number} ms durée
 * @returns {Animation} pour pouvoir l'arrêter
 */
export function slideFrom(element, from, ms) {
  const to = element.getBoundingClientRect();
  // Sa taille change aussi : il est plus petit dans une case partagée.
  const scale = to.width > 0 ? from.width / to.width : 1;
  const dx = from.left + from.width / 2 - (to.left + to.width / 2);
  const dy = from.top + from.height / 2 - (to.top + to.height / 2);
  return element.animate(
    [{ transform: `translate(${dx}px, ${dy}px) scale(${scale})` }, { transform: "none" }],
    { duration: ms, easing: "ease-in-out" }
  );
}
