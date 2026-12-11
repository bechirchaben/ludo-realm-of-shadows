// Pictogrammes du plateau, dessinés en SVG simple (aucun fichier externe,
// aucune bibliothèque d'icônes). Chaque forme est remplie avec la couleur du
// texte de son parent (currentColor) : elle suit donc le thème.
//
// Pourquoi pas generateStructure ? Le moteur du framework JS crée les
// éléments avec document.createElement, qui ne produit que du HTML : un <svg>
// créé ainsi ne s'affiche pas. On construit donc les pictogrammes ici avec
// document.createElementNS, puis on les pose dans les emplacements marqués
// data-icon de la structure (voir mountIcons).

const SVG_NAMESPACE = "http://www.w3.org/2000/svg";

// Repère de dessin : un carré de 24 × 24 unités, dont on connaît le centre
// (pour les rotations).
const VIEW_BOX_SIZE = 24;
const VIEW_BOX = `0 0 ${VIEW_BOX_SIZE} ${VIEW_BOX_SIZE}`;
const VIEW_BOX_CENTER = VIEW_BOX_SIZE / 2;

// Une forme = un tracé SVG (attribut d) ; `evenodd` découpe les trous (œil
// du cheval, croix du bouclier…). `rotate` : rotation en degrés autour du
// centre du repère.
const ICONS = Object.freeze({
  // Cheval : tête de cheval tournée vers la gauche, avec l'œil en creux.
  horse: {
    evenodd: true,
    d: "M8 22 9 15 5.5 13.5C3.5 13 3 11.2 4.2 10L9 5 9.6 1.8 12.2 4.4C16.4 5 19.5 9 19.5 14V22Z"
      + "M9.6 8.6a1.2 1.2 0 1 0 2.4 0a1.2 1.2 0 1 0-2.4 0Z",
  },
  // Chevalier : bouclier marqué d'une croix en creux.
  knight: {
    evenodd: true,
    d: "M12 2 20 5V11C20 16.5 16.5 20.5 12 22 7.5 20.5 4 16.5 4 11V5Z"
      + "M11 7h2v4h3v2h-3v5h-2v-5H8v-2h3Z",
  },
  // Mage : chapeau pointu à large bord, avec un ruban en creux.
  mage: {
    evenodd: true,
    d: "M12 2C13 6 15 11 17.5 15.5L21.5 17C22 19.2 2 19.2 2.5 17L6.5 15.5C9 11 11 6 12 2Z"
      + "M8.4 12.6h7.2l.9 1.8H7.5Z",
  },
  // Voleur : dague (lame, garde, poignée, pommeau), inclinée.
  thief: {
    evenodd: false,
    rotate: 45,
    d: "M12 1 14 4V14H10V4Z M6.5 14H17.5V16H6.5Z M11 16H13V20.5H11Z"
      + "M10.5 22a1.5 1.5 0 1 0 3 0a1.5 1.5 0 1 0-3 0Z",
  },
  // Étoile à 5 branches : réservée aux cases sécurisées.
  star: {
    evenodd: false,
    d: "M12 2 14.9 8.6 22 9.3 16.6 14 18.2 21 12 17.3 5.8 21 7.4 14 2 9.3 9.1 8.6Z",
  },
});

/**
 * Crée le SVG d'un pictogramme. Il est décoratif (aria-hidden) : le nom
 * accessible est porté par l'élément interactif qui le contient.
 * @param {string} name clé de ICONS
 * @returns {SVGSVGElement}
 */
export function createIcon(name) {
  const icon = ICONS[name];
  if (!icon) {
    throw new Error(`Pictogramme inconnu : ${name}`);
  }
  const svg = document.createElementNS(SVG_NAMESPACE, "svg");
  svg.setAttribute("viewBox", VIEW_BOX);
  svg.setAttribute("aria-hidden", "true");
  svg.setAttribute("focusable", "false");
  svg.setAttribute("class", "icon");

  const path = document.createElementNS(SVG_NAMESPACE, "path");
  path.setAttribute("d", icon.d);
  path.setAttribute("fill", "currentColor");
  if (icon.evenodd) {
    path.setAttribute("fill-rule", "evenodd");
  }
  if (icon.rotate) {
    path.setAttribute(
      "transform",
      `rotate(${icon.rotate} ${VIEW_BOX_CENTER} ${VIEW_BOX_CENTER})`
    );
  }
  svg.appendChild(path);
  return svg;
}

/**
 * Pose le pictogramme demandé dans chaque élément marqué data-icon="nom".
 * @param {Element} root
 */
export function mountIcons(root) {
  for (const holder of root.querySelectorAll("[data-icon]")) {
    holder.appendChild(createIcon(holder.dataset.icon));
  }
}
