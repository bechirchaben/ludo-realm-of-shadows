// Héros pris dans un piège (traps/trapHit.js) : animations jouées sur la page, avec
// l'API Web Animations du navigateur, comme les glissements (pawnSlide.js). Rien n'est
// écrit dans le style de l'élément : finie ou arrêtée, l'animation disparaît, et le
// personnage garde sa place et sa taille normales.
// La case du piège réagit avec lui : elle se creuse (Fosse) ou jette un éclair (pics).
// Couleur de l'éclair et du clignotement : celle des pièges du thème (--trap, ambre),
// pas du rouge, que l'on confondrait avec le camp rouge (docs/identite.md). Le trou est
// de la couleur du texte du thème : sombre le jour, clair la nuit, toujours visible.

// Fosse piégée : taille au fond du trou, et inclinaison quand il remonte, sonné.
const FALL_SCALE = 0.3;
const FALL_SINK = "18%";
const FALL_OPACITY = 0.5; // au fond, on le devine encore
const DIZZY_TURN = "12deg";
// Case à pics : écart du tremblement (part de la taille du personnage) et halo de
// l'éclair : contour net et halo (part de sa largeur, en pixels : drop-shadow n'accepte
// pas de pourcentage).
const SHAKE_OFFSET = "14%";
const EDGE_SHARE = 0.08;
const GLOW_SHARE = 0.4;
// Case : anneau intérieur du clignotement, et flou et étendue du trou (part de sa largeur).
const RING_SHARE = 0.2;
const HOLE_BLUR_SHARE = 0.4;
const HOLE_SPREAD_SHARE = 0.15;

const themeColor = (element, name) => getComputedStyle(element).getPropertyValue(name).trim();
const widthOf = (element) => element.getBoundingClientRect().width;

// Moments de la chute, en part de sa durée : au fond, prêt à remonter, remonté, puis
// penché à gauche et à droite (sonné).
const FALL_BOTTOM = 0.35;
const FALL_RISE = 0.5;
const FALL_BACK = 0.72;
const DIZZY_LEFT = 0.82;
const DIZZY_RIGHT = 0.92;

/** S'enfonce en rétrécissant, reste un instant au fond, remonte et vacille. */
function fallFrames() {
  const bottom = { transform: `translateY(${FALL_SINK}) scale(${FALL_SCALE})`, opacity: FALL_OPACITY };
  return [
    { transform: "none", opacity: 1, offset: 0 },
    { ...bottom, offset: FALL_BOTTOM },
    { ...bottom, offset: FALL_RISE },
    { transform: "none", opacity: 1, offset: FALL_BACK },
    { transform: `rotate(-${DIZZY_TURN})`, offset: DIZZY_LEFT },
    { transform: `rotate(${DIZZY_TURN})`, offset: DIZZY_RIGHT },
    { transform: "none", opacity: 1, offset: 1 },
  ].map((frame) => ({ easing: "ease-in-out", ...frame })); // adouci d'une étape à l'autre
}

/** La case se creuse pendant que le héros est au fond. */
function holeFrames(cell) {
  const width = widthOf(cell);
  const hole = { boxShadow: `inset 0 0 ${width * HOLE_BLUR_SHARE}px ${width * HOLE_SPREAD_SHARE}px ${themeColor(cell, "--text")}` };
  const flat = { boxShadow: "none" };
  return [{ ...flat, offset: 0 }, { ...hole, offset: FALL_BOTTOM }, { ...hole, offset: FALL_RISE },
    { ...flat, offset: FALL_BACK }, { ...flat, offset: 1 }];
}

/** Tremble de gauche à droite, avec un éclair autour de lui. */
function shakeFrames(element) {
  const width = widthOf(element);
  const color = themeColor(element, "--trap");
  const glow = `drop-shadow(0 0 ${width * EDGE_SHARE}px ${color}) drop-shadow(0 0 ${width * GLOW_SHARE}px ${color})`;
  const sides = [`-${SHAKE_OFFSET}`, SHAKE_OFFSET, `-${SHAKE_OFFSET}`, SHAKE_OFFSET, `-${SHAKE_OFFSET}`];
  return [
    { transform: "none", filter: "none" },
    ...sides.map((x) => ({ transform: `translateX(${x})`, filter: glow })),
    { transform: "none", filter: "none" },
  ];
}

/** Deux brefs éclats de la case, sans aucun mouvement. */
function flashFrames(element) {
  const ring = `inset 0 0 0 ${widthOf(element) * RING_SHARE}px ${themeColor(element, "--trap")}`;
  // Chaque étape tient jusqu'à la suivante : un éclat net, pas un fondu.
  const off = { boxShadow: "none", easing: "steps(1, end)" };
  const on = { boxShadow: ring, easing: "steps(1, end)" };
  return [off, on, off, on, off];
}

/**
 * @param {Element} element personnage (fall, shake) ou case du piège (flash)
 * @param {"fall"|"shake"|"flash"} motion
 * @param {number} ms durée
 * @returns {Animation[]} pour pouvoir les arrêter
 */
export function playHit(element, motion, ms) {
  const timing = { duration: ms };
  const cell = element.closest("[data-place]"); // la case elle-même pour un clignotement
  if (motion === "fall") return [element.animate(fallFrames(), timing), cell.animate(holeFrames(cell), timing)];
  if (motion === "shake") return [element.animate(shakeFrames(element), timing), cell.animate(flashFrames(cell), timing)];
  return [element.animate(flashFrames(element), timing)];
}
