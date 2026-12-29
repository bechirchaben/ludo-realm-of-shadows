// Aide repliable « Traits et pouvoirs des héros » (docs/regles.md) : ce que les
// héros font tout seuls (traits, blocage), puis les pouvoirs, un seul par tour.
// Seulement ce qui est déjà en vigueur. Les cartes ont leur aide, juste après
// (cards/cardsHelp.js).
// Fermée au départ (ui/helpList.js).

import { Icon } from "../board/icons.js";
import {
  ARCANE_SHIELD_RANGE, HAND_MAX, POWER_COOLDOWNS, SHADOW_BONUS, SHIELD_BASH_PUSH, STEAL_RANGE, SWAP_RANGE,
} from "../config/constants.js";
import { helpDetails, helpList, helpNote } from "../ui/helpList.js";
import { plural } from "../utils/words.js";

const picture = (className, children, icon) =>
  ({ tag: "span", props: { class: `traits__picture ${className}`, dataIcon: icon, "aria-hidden": "true" }, children });

const character = (name) => picture("", [{ tag: Icon, props: { name } }], name);

// Les mêmes barrières que sur le plateau.
const blockade = picture("traits__picture--cell", [{ tag: "span", props: { class: "blockade" } }]);

// Le même signe que sur un personnage protégé (components/_ward.scss).
const ward = picture("traits__picture--ward", [{ tag: Icon, props: { name: "mage" } }, { tag: "span", props: { class: "ward" } }], "mage");

const TRAITS = [
  {
    image: character("horse"),
    name: "Cheval, trot",
    text: "avec un 1, un 3 ou un 5 tiré au dé (pas avec un Dé pipé), il avance d'une case de plus sur le circuit, si c'est possible.",
  },
  {
    image: character("knight"),
    name: "Chevalier, armure lourde",
    text: "seul un 6 peut le capturer ; avec une autre face, l'adversaire partage sa case.",
  },
  {
    image: ward,
    name: "Mage, protection arcanique",
    text: `sur une étoile ou un départ, il protège des pouvoirs adverses ses alliés à ${plural(ARCANE_SHIELD_RANGE, "case")} ou moins, `
      + "et lui-même. Ils portent cette étincelle. Une capture reste possible.",
  },
  {
    image: blockade,
    name: "Blocage",
    text: "les adversaires ne peuvent ni s'arrêter ni passer sur une case du circuit tenue par deux héros du même joueur. "
      + "La nuit, un blocage adverse ne bloque pas.",
  },
  {
    image: character("thief"),
    name: "Voleur, marche ombragée",
    text: `les pièges ne lui font rien. La nuit, il avance de ${plural(SHADOW_BONUS, "case")} de plus sur le circuit, `
      + "si c'est possible (pas avec un Dé pipé).",
  },
];

const POWERS = [
  {
    image: character("horse"),
    name: "Cheval, saut d'obstacle",
    text: "en se déplaçant, il passe par-dessus un blocage adverse qui l'arrête, sans s'y arrêter.",
  },
  {
    image: character("knight"),
    name: "Chevalier, coup de bouclier",
    text: `avant le lancer, il repousse de ${plural(SHIELD_BASH_PUSH, "case")} un adversaire juste devant ou derrière lui. `
      + "Le repoussé capture qui il rejoint, sauf sur une étoile ou un départ. La nuit, il frappe à l'aveugle, "
      + "devant ou derrière : un adversaire non protégé sur cette case recule, mais vous ne savez pas si vous avez touché.",
  },
  {
    image: character("mage"),
    name: "Mage, échange téléporté",
    text: `avant le lancer, il échange sa place avec un héros à ${plural(SWAP_RANGE, "case")} ou moins, allié ou adverse, sans capture. `
      + "La nuit, seulement avec vos héros.",
  },
  {
    image: character("thief"),
    name: "Voleur, vol à la tire",
    text: `avant le lancer, il prend une carte au hasard à un adversaire dont un héros est à ${plural(STEAL_RANGE, "case")} ou moins. `
      + `Seuls son joueur et le volé voient laquelle. Si vous avez déjà ${HAND_MAX}\u00a0cartes, vous choisissez : `
      + "jeter la carte volée, ou la garder en jetant une de vos cartes (sinon, à la fin du temps, elle est jetée). "
      + "Impossible la nuit.",
  },
];

const POWERS_NOTE = "Un pouvoir ne vise jamais un adversaire posé sur une étoile, sur un départ, "
  + "ou protégé par son Mage. Le jeu vous propose seulement ceux qui sont possibles.";

// Recharge (règle 38) : les nombres viennent de config/constants.js.
const COOLDOWN_NOTE = `Recharge\u00a0: après usage, un pouvoir revient au bout de ${plural(POWER_COOLDOWNS.swap, "tour")} `
  + `de son joueur pour le Mage, ${plural(POWER_COOLDOWNS.steal, "tour")} pour le Voleur et `
  + `${plural(POWER_COOLDOWNS.shieldBash, "tour")} pour le Chevalier ; le Cheval n'a pas de recharge. `
  + "La tuile du héros s'assombrit avec le nombre de tours qui restent. Un tour sauté compte, "
  + "pas le tour en plus d'un Sprint double. Dans la liste des joueurs, on voit aussi les recharges des autres.";

const subtitle = (text) => ({ tag: "h3", props: { class: "traits__subtitle" }, children: [text] });

/** Composant. */
export function TraitsHelp() {
  return helpDetails("traits", "Traits et pouvoirs des héros", [
    subtitle("Traits : ils agissent tout seuls"),
    helpList(TRAITS),
    subtitle("Pouvoirs : un seul par tour, au choix"),
    helpList(POWERS),
    helpNote(POWERS_NOTE),
    helpNote(COOLDOWN_NOTE),
  ]);
}
