// Le dé : sa face, et l'animation du lancer.
//
// Le dé est une grille 3 × 3 dessinée en HTML/CSS : 7 emplacements de points
// (coins, milieux des côtés gauche et droit, centre). La face est donnée par
// l'attribut data-face ; le Sass (components/_dice.scss) montre les points de
// chaque face, placés comme sur un vrai dé. Les points sont décoratifs : le nom
// accessible du dé (« Dé : 4 ») donne la valeur.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { DICE_FACES, DICE_ROLL_ANIMATION_MS, DICE_ROLL_FRAME_MS } from "../config/constants.js";
import { diceLabel } from "./rollResponse.js";

// Emplacements des points : haut-gauche, haut-droite, milieu-gauche, centre,
// milieu-droite, bas-gauche, bas-droite.
const PIP_POSITIONS = Object.freeze(["tl", "tr", "ml", "c", "mr", "bl", "br"]);

export class Dice extends Component {
  static propTypes = { store: "object" };

  constructor(props) {
    super(props);
    // passingFace : face qui défile pendant le lancer, sinon null.
    this.state = { passingFace: null };
    followStore(this, props.store, ({ dice }) => dice);
  }

  /**
   * Pendant le lancer, les faces défilent dans l'ordre (1, 2, 3…) : rien n'est tiré
   * au hasard ici. La durée est décidée par game/gameView.js.
   */
  didUpdate(oldProps, oldState) {
    const { isRolling } = this.state;
    if (isRolling === oldState.isRolling) return;
    this.stopFrames?.();
    this.setState({ passingFace: null });
    if (!isRolling) return;
    this.stopFrames = this.every(DICE_ROLL_FRAME_MS, () => {
      this.setState(({ passingFace, face }) => ({ passingFace: ((passingFace ?? face) % DICE_FACES) + 1 }));
    });
  }

  render() {
    const { face, isRolling, passingFace } = this.state;
    return {
      tag: "div",
      props: {
        class: isRolling ? "dice dice--rolling" : "dice",
        role: "img",
        "aria-label": diceLabel(face),
        dataFace: String(isRolling ? passingFace ?? face : face),
        // Durée de l'animation, lue par le Sass : une seule valeur, dans constants.js.
        style: `--dice-roll-duration: ${DICE_ROLL_ANIMATION_MS}ms`,
      },
      children: PIP_POSITIONS.map((position) => ({
        tag: "span",
        props: { class: `dice__pip dice__pip--${position}`, "aria-hidden": "true" },
      })),
    };
  }
}
