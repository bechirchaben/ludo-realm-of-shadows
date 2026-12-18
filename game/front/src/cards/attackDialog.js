// Fenêtre « Vous avez été touché ! » : au début de mon tour, les attaques reçues depuis
// mon tour précédent (cards/attackNews.js), l'une sous l'autre : la carte qui se
// retourne, qui l'a jouée et son effet. Elle raconte seulement : le journal les a déjà
// annoncées et le serveur les a déjà appliquées. Mon minuteur continue : le temps
// restant est affiché dedans, et l'alerte « Plus que N secondes » y est lue (le reste
// de la page est inerte). Si le tour passe à un autre joueur, elle se ferme.
//
// Un piège tombé sur moi l'ouvre tout de suite (demande `now`), sans minuteur : mon
// tour s'arrête peut-être là. Elle reste alors ouverte jusqu'à « J'ai compris », que le
// recul du héros attend (game/gameView.js). À la fermeture, attackNews repasse à null.
//
// Élément <dialog> ouvert par showModal() : le reste de la page devient inerte, le
// clavier reste dans la fenêtre et Échap la ferme. Le focus va sur « J'ai compris »,
// puis revient où il était.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { isMyTurn } from "../game/gameState.js";
import { lowTimeText } from "../turn/countdown.js";
import { TurnTimer } from "../turn/turnTimer.js";
import { describeAttack } from "./attackNews.js";
import { cardFaceParts } from "./cardFace.js";

const TITLE = "Vous avez été touché\u00a0!";

/** Une attaque : sa carte (ou le Voleur), de sa sorte (attaque ou piège), puis la phrase. */
const attackItem = ({ id, kind, icon, name, text }, index) => ({
  tag: "li",
  key: id,
  props: { class: "attack-dialog__item", style: `--reveal-index: ${index};` },
  children: [
    {
      tag: "div",
      props: { class: `day-card day-card--${kind} day-card--revealed attack-dialog__card` },
      children: cardFaceParts({ kind, icon, name, short: "" }),
    },
    { tag: "p", props: { class: "attack-dialog__text" }, children: [text] },
  ],
});

export class AttackDialog extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : attackNews et game
    onClosed: "function", // fermée sans endroit où rendre le focus
  };

  // items : attaques montrées, [{ id, icon, name, text }] ; lowText : alerte du minuteur.
  state = { items: [], lowText: null, isNow: false };

  wantsOpen = false;

  returnTo = null; // élément qui avait le focus avant l'ouverture

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ attackNews, game }) => ({ attackNews, game }));
  }

  didUpdate(oldProps, oldState) {
    const { attackNews, game } = this.state;
    if (attackNews !== oldState.attackNews && attackNews) {
      this.returnTo = this.dialog.open ? this.returnTo : document.activeElement;
      this.wantsOpen = true;
      this.setState({
        items: attackNews.attacks.map((attack) => describeAttack(attack, game)),
        isNow: attackNews.now === true,
      });
    } else if (this.wantsOpen) {
      this.wantsOpen = false;
      if (!this.dialog.open) this.dialog.showModal();
      this.button.focus();
    } else if (this.dialog.open && !this.state.isNow && game !== oldState.game && !isMyTurn(game)) {
      // Mon tour est fini (temps écoulé) : la fenêtre n'a plus lieu d'être.
      this.close();
    }
  }

  close = () => this.dialog.close();

  /** Après « J'ai compris » comme après Échap : le focus revient où il était. */
  handleClose = () => {
    this.setState({ items: [], lowText: null, isNow: false });
    this.props.store.setState({ attackNews: null }); // lu : le recul d'un piège peut suivre
    const target = this.returnTo;
    this.returnTo = null;
    if (target?.isConnected && target !== document.body) target.focus();
    else this.props.onClosed();
  };

  render() {
    const { items, game, lowText, isNow } = this.state;
    const isOpen = items.length > 0;
    const hasTurn = isOpen && !isNow && Boolean(game) && isMyTurn(game);
    return {
      tag: "dialog",
      props: {
        id: "attack-dialog",
        class: "attack-dialog",
        role: "dialog",
        "aria-modal": "true",
        "aria-labelledby": "attack-dialog-title",
        "aria-describedby": "attack-dialog-list",
        onClose: this.handleClose,
        ref: (element) => { this.dialog = element; },
      },
      children: [
        { tag: "h2", props: { id: "attack-dialog-title", class: "attack-dialog__title" }, children: [TITLE] },
        { tag: "ol", props: { id: "attack-dialog-list", class: "attack-dialog__list" }, children: items.map(attackItem) },
        {
          tag: "div",
          props: { class: "attack-dialog__timer", hidden: !hasTurn },
          children: [
            { tag: "p", props: { class: "attack-dialog__turn" }, children: ["C'est votre tour, le temps continue\u00a0:"] },
            // Monté seulement quand la fenêtre est ouverte et que c'est mon tour : sa
            // minuterie s'arrête avec lui.
            hasTurn && {
              tag: TurnTimer,
              props: { store: this.props.store, onLow: (seconds) => this.setState({ lowText: lowTimeText(seconds) }) },
            },
          ],
        },
        // Seule région lue pendant que la fenêtre est ouverte : l'alerte du minuteur.
        { tag: "p", props: { class: "visually-hidden", "aria-live": "polite" }, children: [lowText] },
        {
          tag: "button",
          props: {
            type: "button",
            class: "button button--primary attack-dialog__close",
            onClick: this.close,
            ref: (element) => { this.button = element; },
          },
          children: ["J'ai compris"],
        },
      ],
    };
  }
}
