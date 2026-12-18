// Panneau « Vos cartes » : le Paquet Jour et la défausse, le nombre de cartes en main,
// puis ma main, en vraies cartes. Une carte jouable est un bouton : un clic la joue,
// ou ouvre ses choix juste dessous (face du Dé pipé, adversaire, héros à repousser).
// Une carte qui ne peut pas servir maintenant reste visible, grisée, avec la raison
// écrite (game/availability.js). La carte piochée sort du paquet et se retourne.
// Information cachée : le serveur n'envoie que ma main (`hand`).

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { CARD_APPEAR_MS, CARD_DRAW_MS, CARD_DRAW_STAGGER_MS, HAND_MAX } from "../config/constants.js";
import { cardReason } from "../game/availability.js";
import { ChoiceList } from "../ui/choiceList.js";
import { cardFaceParts, cardOf } from "./cardFace.js";
import { deckPiles } from "./deckPile.js";

const EMPTY_HAND = "Aucune carte en main pour l'instant.";

/** Nom stable de chaque carte : deux Dés pipés deviennent « loadedDice:0 » et « loadedDice:1 ». */
const handKeys = (hand) => hand.map((id, index) => `${id}:${hand.slice(0, index).filter((other) => other === id).length}`);

/** Centre d'un élément à l'écran. */
const centerOf = (element) => {
  const box = element.getBoundingClientRect();
  return { x: box.left + box.width / 2, y: box.top + box.height / 2 };
};

export class HandPanel extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, controls (cards, isBusy) et drawn
    onPlayCard: "function", // (nom d'un choix, voir cards/cardOptions.js)
    onPreviewCard: "function", // (nom du choix survolé ou qui a le focus, ou null)
    onFocusLost: "function", // la carte qui avait le focus a été jouée
  };

  state = { open: null }; // carte de la main dont les choix sont ouverts

  shownDraw = null; // dernière pioche animée

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ game, controls, drawn }) =>
      ({ game, blocks: controls.cards, isBusy: controls.isBusy, drawn }));
  }

  didUpdate() {
    const { game, drawn, open } = this.state;
    // La carte ouverte n'est plus proposée (jouée, tour fini) : ses choix se ferment.
    if (open && !this.openBlock()) this.setState({ open: null });
    if (this.hadFocus && !this.section.contains(document.activeElement)) this.moveFocus();
    if (drawn && drawn !== this.shownDraw && game && game.version >= drawn.version) {
      this.shownDraw = drawn;
      this.animateDraw(drawn.count);
    }
    if (this.focusAfter) this.section.querySelector(`[data-hand-key="${this.focusAfter}"]`)?.focus();
    this.focusAfter = null;
  }

  /** Choix de la carte ouverte, ou undefined. */
  openBlock() {
    const { blocks, open } = this.state;
    return open ? blocks.find(({ key }) => key === open.split(":")[0]) : undefined;
  }

  /** La carte (ou le choix) qui avait le focus a disparu : vers une autre carte jouable, sinon le dé. */
  moveFocus() {
    const next = this.section.querySelector("button.day-card");
    if (next) next.focus();
    else this.props.onFocusLost();
  }

  /** Clic sur une carte jouable : elle est jouée, ou ses choix s'ouvrent (ou se ferment). */
  choose(handKey, block, card) {
    if (this.state.isBusy) return;
    if (card.choice === "none") this.props.onPlayCard(block.options[0].key);
    else this.setState({ open: this.state.open === handKey ? null : handKey });
  }

  close = () => {
    this.focusAfter = this.state.open;
    this.setState({ open: null });
  };

  /**
   * Pioche : chaque nouvelle carte (les dernières de la main) part du paquet, arrive
   * à sa place et se retourne. Rien ne bloque : la carte est déjà là et cliquable.
   * Les mouvements sont dans components/_day-card.scss (coupés sous « réduire les
   * animations », où la carte apparaît simplement).
   */
  animateDraw(count) {
    if (!this.deck) return;
    const from = centerOf(this.deck);
    const cards = [...this.section.querySelectorAll(".day-card")].slice(-count);
    cards.forEach((element, index) => {
      const to = centerOf(element);
      element.style.setProperty("--draw-x", `${from.x - to.x}px`);
      element.style.setProperty("--draw-y", `${from.y - to.y}px`);
      element.style.setProperty("--draw-delay", `${index * CARD_DRAW_STAGGER_MS}ms`);
      element.dataset.drawn = "true";
      this.after(CARD_DRAW_MS + index * CARD_DRAW_STAGGER_MS, () => { delete element.dataset.drawn; });
    });
  }

  /** Une carte de ma main : un bouton si le serveur la propose, sinon une carte grisée et sa raison. */
  renderCard(id, handKey) {
    const { game, blocks, isBusy, open } = this.state;
    const card = cardOf(id);
    const block = blocks.find(({ key }) => key === id);
    const reason = block ? null : cardReason(game, id);
    const prefix = `hand-${handKey.replace(":", "-")}`;
    const status = reason ? `Indisponible\u00a0: ${reason}` : (card.choice === "none" ? "Jouer" : "Choisir…");
    const parts = [
      ...cardFaceParts(card, prefix),
      { tag: "span", props: { id: `${prefix}-status`, class: "day-card__status" }, children: [status] },
    ];
    const common = { class: `day-card day-card--${card.kind}`, dataHandKey: handKey, dataCard: id };
    if (reason) return { tag: "div", key: handKey, props: { ...common, class: `${common.class} day-card--off` }, children: parts };
    return {
      tag: "button",
      key: handKey,
      props: {
        ...common,
        type: "button",
        "aria-label": `${card.name}, carte ${card.kind === "attack" ? "d'attaque" : "pour vous"}`,
        "aria-describedby": `${prefix}-text ${prefix}-status`,
        "aria-expanded": card.choice === "none" ? null : open === handKey,
        "aria-controls": card.choice === "none" ? null : `choices-${id}`,
        "aria-disabled": isBusy ? "true" : null,
        onClick: () => this.choose(handKey, block, card),
      },
      children: parts,
    };
  }

  /** La main, et les choix ouverts juste après leur carte (toute la largeur). */
  renderHand(hand) {
    if (hand.length === 0) return { tag: "p", props: { class: "hand-panel__empty" }, children: [EMPTY_HAND] };
    const { isBusy, open } = this.state;
    const openBlock = this.openBlock();
    return {
      tag: "div",
      props: { class: "hand-panel__cards" },
      children: handKeys(hand).flatMap((handKey, index) => {
        const card = this.renderCard(hand[index], handKey);
        if (handKey !== open || !openBlock) return [card];
        const choices = {
          tag: ChoiceList,
          key: `choices:${handKey}`,
          props: {
            block: openBlock, isBusy, onChoose: this.props.onPlayCard, onPreview: this.props.onPreviewCard, onClose: this.close,
          },
        };
        return [card, choices];
      }),
    };
  }

  render() {
    const { game } = this.state;
    const isShown = Boolean(game) && game.status === "playing";
    // Dernier moment pour le savoir : un élément retiré perd le focus.
    this.hadFocus = Boolean(this.section?.contains(document.activeElement));
    return {
      tag: "section",
      props: {
        id: "hand",
        class: "hand-panel",
        "aria-labelledby": "hand-title",
        hidden: !isShown,
        // Durées des animations de la pioche (config/constants.js), lues par le Sass.
        style: `--draw-ms: ${CARD_DRAW_MS}ms; --appear-ms: ${CARD_APPEAR_MS}ms;`,
        ref: (element) => { this.section = element; },
      },
      children: isShown ? [
        {
          tag: "div",
          props: { class: "hand-panel__header" },
          children: [
            { tag: "h2", props: { id: "hand-title", class: "hand-panel__title" }, children: ["Vos cartes"] },
            { tag: "p", props: { class: "hand-panel__count" }, children: [`En main\u00a0: ${game.hand.length} sur ${HAND_MAX}`] },
          ],
        },
        game.deck && deckPiles(game.deck, (element) => { this.deck = element; }),
        this.renderHand(game.hand),
      ] : [],
    };
  }
}
