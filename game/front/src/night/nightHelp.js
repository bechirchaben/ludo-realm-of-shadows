// Aide repliable « Le Tour Nocturne » (docs/regles.md) : le rythme du jour et de la nuit,
// ce qu'on voit la nuit et ce qui change. Même présentation que les autres aides
// (components/_traits.scss, ui/helpList.js) ; fermée au départ.

import { Icon } from "../board/icons.js";
import { DAY_ROUNDS, NIGHT_ROUNDS, SHADOW_BONUS, SHIELD_BASH_PUSH } from "../config/constants.js";
import { helpDetails, helpList } from "../ui/helpList.js";
import { plural } from "../utils/words.js";

const picture = (icon) => ({
  tag: "span",
  props: { class: "traits__picture", dataIcon: icon, "aria-hidden": "true" },
  children: [{ tag: Icon, props: { name: icon } }],
});

const LINES = [
  {
    image: picture("moon"),
    name: "Rythme",
    text: `${plural(DAY_ROUNDS, "tour")} complets de jour, puis ${plural(NIGHT_ROUNDS, "tour")} de nuit, et ainsi `
      + "de suite. Un tour complet est fini quand chaque joueur a joué une fois. Le compteur du panneau du tour "
      + "dit quand la nuit arrive, ou combien de tours elle dure encore.",
  },
  {
    image: picture("star"),
    name: "Ce qu'on voit",
    text: "la nuit, le plateau s'assombrit et vous ne voyez plus que vos héros sur le circuit et dans les "
      + "couloirs. Les écuries, les arrivées, les lancers, les cartes jouées et le nombre de cartes restent visibles.",
  },
  {
    image: picture("horse"),
    name: "Blocages et captures",
    text: "un blocage adverse ne bloque plus. Si votre héros s'arrête sur un adversaire caché, il le capture "
      + "comme de jour (sauf sur une étoile ou un départ, et sauf l'armure du Chevalier) : vous le découvrez après.",
  },
  {
    image: picture("knight"),
    name: "Coup de bouclier à l'aveugle",
    text: "le Chevalier frappe devant ou derrière lui. Un adversaire non protégé sur cette case recule de "
      + `${SHIELD_BASH_PUSH}\u00a0cases, mais vous ne savez pas si vous avez touché.`,
  },
  {
    image: picture("thief"),
    name: "Voleur",
    text: `sur le circuit, il avance de ${plural(SHADOW_BONUS, "case")} de plus, si c'est possible `
      + "(pas avec un Dé pipé).",
  },
  {
    image: picture("forcePush"),
    name: "Impossible la nuit",
    text: "la Poussée de force, le Vol à la tire et l'Échange avec un adversaire. L'Échange avec un de vos "
      + "héros et le Lancer maudit restent permis. Les pièges marchent comme de jour.",
  },
];

/** Composant. */
export function NightHelp() {
  return helpDetails("night-help", "Le Tour Nocturne", [helpList(LINES)]);
}
