// Pictogrammes du jeu, dessinés en SVG simple (aucun fichier externe, aucune
// bibliothèque d'icônes). Chaque forme est remplie avec la couleur du texte de
// son parent (currentColor) : elle suit donc le thème.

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
  // Cartes Jour (cards/cardList.js) : un pictogramme par carte, sous son id.
  // Dé pipé : un dé, ses cinq points en creux.
  loadedDice: {
    evenodd: true,
    d: "M6 3h12a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"
      + "M6.4 8a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0Z M14.4 8a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0Z"
      + "M10.4 12a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0Z"
      + "M6.4 16a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0Z M14.4 16a1.6 1.6 0 1 0 3.2 0a1.6 1.6 0 1 0-3.2 0Z",
  },
  // Sprint double : deux flèches pleines vers l'avant.
  doubleSprint: {
    evenodd: false,
    d: "M2 5 11 12 2 19Z M12 5 21 12 12 19Z",
  },
  // Lancer maudit : crâne, yeux et dents en creux.
  cursedRoll: {
    evenodd: true,
    d: "M12 2C7 2 3.5 5.5 3.5 10c0 2.7 1.3 4.8 3.3 6V20a1 1 0 0 0 1 1h8.4a1 1 0 0 0 1-1v-4"
      + "c2-1.2 3.3-3.3 3.3-6C20.5 5.5 17 2 12 2Z"
      + "M6.8 10.5a2.2 2.2 0 1 0 4.4 0a2.2 2.2 0 1 0-4.4 0Z M12.8 10.5a2.2 2.2 0 1 0 4.4 0a2.2 2.2 0 1 0-4.4 0Z"
      + "M10 17.5h1.2V21H10Z M12.8 17.5H14V21h-1.2Z",
  },
  // Poussée de force : grosse flèche vers l'arrière, et deux traits de vitesse.
  forcePush: {
    evenodd: false,
    d: "M2 12 10 4V8.5H15V15.5H10V20Z M17 8.5H19V15.5H17Z M20.5 8.5H22V15.5H20.5Z",
  },
  // Fosse piégée : le sol coupé par un trou en entonnoir, une flèche qui y tombe en creux.
  pitTrap: {
    evenodd: true,
    d: "M1 7h22v3H18.5L16 22H8L5.5 10H1Z M10.75 11h2.5v4.5H16L12 20 8 15.5h2.75Z",
  },
  // Case à pics : trois pointes sur une dalle.
  spikeTrap: {
    evenodd: false,
    d: "M2 19h20v3H2Z M3 19 6.5 7 10 19Z M8.5 19 12 3 15.5 19Z M14 19 17.5 7 21 19Z",
  },
  // Croissant de lune : le dos des cartes Jour (charte « Clair de lune »).
  moon: {
    evenodd: false,
    d: "M14 2A10 10 0 1 0 22 16 8 8 0 0 1 14 2Z",
  },
  // Soleil : le jour du Tour Nocturne (compteur, bandeau « Le jour se lève »).
  sun: {
    evenodd: false,
    d: "M7 12a5 5 0 1 0 10 0a5 5 0 1 0-10 0ZM11 1h2v4h-2ZM11 19h2v4h-2ZM1 11h4v2H1ZM19 11h4v2h-4Z"
      + "M4.2 5.6 5.6 4.2 8.4 7 7 8.4ZM18.4 4.2 19.8 5.6 17 8.4 15.6 7Z"
      + "M4.2 18.4 7 15.6 8.4 17 5.6 19.8ZM15.6 17 17 15.6 19.8 18.4 18.4 19.8Z",
  },
  // Étoile à 5 branches : réservée aux cases sécurisées.
  star: {
    evenodd: false,
    d: "M12 2 14.9 8.6 22 9.3 16.6 14 18.2 21 12 17.3 5.8 21 7.4 14 2 9.3 9.1 8.6Z",
  },
});

/**
 * Composant : { tag: Icon, props: { name: "horse" } }. Le pictogramme est
 * décoratif (aria-hidden) : le nom accessible est porté par l'élément interactif
 * qui le contient.
 * @param {{name: string}} props clé de ICONS
 */
export function Icon({ name }) {
  const icon = ICONS[name];
  if (!icon) throw new Error(`Pictogramme inconnu : ${name}`);
  return {
    tag: "svg",
    props: { viewBox: VIEW_BOX, "aria-hidden": "true", focusable: "false", class: "icon" },
    children: [{
      tag: "path",
      props: {
        d: icon.d,
        fill: "currentColor",
        "fill-rule": icon.evenodd ? "evenodd" : null,
        transform: icon.rotate ? `rotate(${icon.rotate} ${VIEW_BOX_CENTER} ${VIEW_BOX_CENTER})` : null,
      },
    }],
  };
}
