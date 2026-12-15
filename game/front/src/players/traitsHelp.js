// Aide repliable « Les traits des héros » : ce que le Cheval et le Chevalier font
// tout seuls, et ce qu'est un blocage (docs/regles.md). Seulement les traits déjà en
// vigueur : le Mage et le Voleur auront les leurs plus tard.
//
// <details> s'ouvre au clavier et dit son état aux lecteurs d'écran, sans code. Il est
// fermé au départ ; le framework ne touche pas à `open`, il reste donc comme on l'a laissé.

import { Icon } from "../board/icons.js";

const picture = (className, children, icon) =>
  ({ tag: "span", props: { class: `traits__picture ${className}`, dataIcon: icon, "aria-hidden": "true" }, children });

const character = (name) => picture("", [{ tag: Icon, props: { name } }], name);

// Les mêmes barrières que sur le plateau.
const blockade = picture("traits__picture--cell", [{ tag: "span", props: { class: "blockade" } }]);

const TRAITS = [
  {
    image: character("horse"),
    name: "Cheval, trot",
    text: "avec un 1, un 3 ou un 5, il avance d'une case de plus sur le circuit, si c'est possible.",
  },
  {
    image: character("knight"),
    name: "Chevalier, armure lourde",
    text: "seul un 6 peut le capturer ; avec une autre face, l'adversaire partage sa case.",
  },
  {
    image: blockade,
    name: "Blocage",
    text: "les adversaires ne peuvent ni s'arrêter ni passer sur une case du circuit tenue par deux héros du même joueur.",
  },
];

/** Composant. */
export function TraitsHelp() {
  return {
    tag: "details",
    props: { id: "traits", class: "traits" },
    children: [
      { tag: "summary", props: { class: "traits__title" }, children: ["Les traits des héros"] },
      {
        tag: "ul",
        props: { class: "traits__list" },
        children: TRAITS.map(({ image, name, text }) => ({
          tag: "li",
          key: name,
          props: { class: "traits__line" },
          children: [
            image,
            { tag: "p", props: { class: "traits__text" }, children: [{ tag: "strong", children: [name] }, `\u00a0: ${text}`] },
          ],
        })),
      },
    ],
  };
}
