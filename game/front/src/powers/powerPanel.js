// Panneau « Pouvoirs des héros » : une tuile par héros, avec son image et le nom de son
// pouvoir. Disponible (proposé par le serveur dans `turn.powers`) : la tuile est un
// bouton qui brille ; un clic ouvre les cibles juste dessous. Indisponible : grisée,
// non cliquable, avec la raison écrite (game/availability.js). En recharge (`cooldown`,
// règle 38) : assombrie, on voit encore le héros à travers, avec un gros compteur (3, 2,
// 1) et « Recharge : encore N tours » écrit. Le Saut d'obstacle du Cheval est seulement
// expliqué : il se choisit en déplaçant le Cheval.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { Icon } from "../board/icons.js";
import { JUMP_POWER, POWERS } from "../config/constants.js";
import { powerReason } from "../game/availability.js";
import { isMyTurn, me } from "../game/gameState.js";
import { characterName } from "../game/pawnNames.js";
import { ChoiceList } from "../ui/choiceList.js";
import { cooldownLabel, cooldownText } from "./cooldown.js";

const INTRO = "Un seul pouvoir par tour, avant le lancer.";
const JUMP_TEXT = "Se choisit en déplaçant le Cheval quand un blocage adverse le gêne.";
// État « Utilisé ce tour » (--used) : ne sert plus qu'avec un serveur sans `cooldown`
// (règle 38) ; gardé volontairement pour rester compatible.
const USED_TEXT = "Utilisé ce tour";

// Le pouvoir de chaque héros, par son id (horse, knight, mage, thief).
const HERO_POWERS = new Map([JUMP_POWER, ...POWERS].map((power) => [power.character, power]));

/** Contenu d'une tuile : l'image du héros, son nom, celui de son pouvoir, son état écrit. */
const tileParts = ({ character, hero, power, status, statusId = null }) => [
  {
    tag: "span",
    props: { class: "power-tile__icon", dataIcon: character, "aria-hidden": "true" },
    children: [{ tag: Icon, props: { name: character } }],
  },
  { tag: "span", props: { class: "power-tile__hero" }, children: [hero] },
  { tag: "span", props: { class: "power-tile__name" }, children: [power.name] },
  { tag: "span", props: { id: statusId, class: "power-tile__status" }, children: [status] },
];

export class PowerPanel extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game et controls (powers, isBusy)
    onUsePower: "function", // (nom d'une cible, voir powers/powerOptions.js)
    onPreviewPower: "function", // (nom de la cible survolée ou qui a le focus, ou null)
    onOpen: "function", // les cibles d'un héros s'ouvrent (la pose d'un piège s'arrête)
    onFocusLost: "function", // la tuile ou la cible qui avait le focus a disparu
  };

  // open : héros dont les cibles sont ouvertes ; used : héros dont je viens d'utiliser le pouvoir.
  state = { open: null, used: null };

  focusAfter = null; // héros dont la tuile reprend le focus après « Fermer »

  constructor(props) {
    super(props);
    followStore(this, props.store, ({ game, controls }) => ({ game, blocks: controls.powers, isBusy: controls.isBusy }));
  }

  didUpdate() {
    const { game, open, used } = this.state;
    if (open !== null && !this.blockOf(open)) this.setState({ open: null });
    if (used !== null && !(game && isMyTurn(game))) this.setState({ used: null });
    if (this.hadFocus && !this.section.contains(document.activeElement)) {
      const next = this.section.querySelector("button.power-tile");
      if (next) next.focus();
      else this.props.onFocusLost();
    }
    if (this.focusAfter !== null) this.section.querySelector(`[data-pawn="${this.focusAfter}"]`)?.focus();
    this.focusAfter = null;
  }

  /** Cibles proposées pour ce héros, ou undefined. */
  blockOf(pawn) {
    return this.state.blocks.find((block) => block.key.endsWith(`:${pawn}`));
  }

  toggle(pawn) {
    if (this.state.isBusy) return;
    const opens = this.state.open !== pawn;
    if (opens) this.props.onOpen();
    this.setState({ open: opens ? pawn : null });
  }

  close = () => {
    this.focusAfter = this.state.open;
    this.setState({ open: null });
  };

  use = (key) => {
    if (this.state.isBusy) return;
    this.setState({ used: this.state.open });
    this.props.onUsePower(key);
  };

  /** Héros en recharge : tuile assombrie, gros compteur (décoratif) et phrase écrite. */
  renderCooldown(player, { pawn, character, cooldown }, power) {
    const hero = characterName(player, pawn);
    const counter = { tag: "span", props: { class: "power-tile__counter", "aria-hidden": "true" }, children: [String(cooldown)] };
    return {
      tag: "div",
      key: pawn,
      props: {
        class: "power-tile power-tile--cooldown", dataPawn: String(pawn), dataCamp: player.camp,
        role: "group", "aria-label": cooldownLabel(hero, power.name, cooldown),
      },
      children: [...tileParts({ character, hero, power, status: cooldownText(cooldown) }), counter],
    };
  }

  /** Une tuile : bouton si le pouvoir est proposé, sinon une tuile grisée et sa raison. */
  renderTile(player, { pawn, character, cooldown }) {
    const { game, open, used, isBusy } = this.state;
    const power = HERO_POWERS.get(character);
    if (power !== JUMP_POWER && cooldown > 0) return this.renderCooldown(player, { pawn, character, cooldown }, power);
    const block = this.blockOf(pawn);
    const isUsed = used === pawn && game.turn.powerUsed;
    const reason = power === JUMP_POWER || block ? null : powerReason(game, pawn, power.id);
    // La nuit, le Coup de bouclier n'a pas de cible : on choisit un côté (powers/powerOptions.js).
    const choice = block?.blind ? "un côté" : "une cible";
    let status = block ? `Disponible\u00a0: choisir ${choice}` : `Indisponible\u00a0: ${reason}`;
    let state = block ? "ready" : "off";
    if (power === JUMP_POWER) [status, state] = [JUMP_TEXT, "info"];
    if (isUsed) [status, state] = [USED_TEXT, "used"];
    const statusId = `power-status-${pawn}`;
    const children = tileParts({ character, hero: characterName(player, pawn), power, status, statusId });
    const common = { class: `power-tile power-tile--${state}`, dataPawn: String(pawn), dataCamp: player.camp };
    if (state !== "ready") return { tag: "div", key: pawn, props: common, children };
    return {
      tag: "button",
      key: pawn,
      props: {
        ...common,
        type: "button",
        "aria-label": block.name,
        "aria-describedby": statusId,
        "aria-expanded": open === pawn,
        "aria-controls": `choices-${block.key}`,
        "aria-disabled": isBusy ? "true" : null,
        onClick: () => this.toggle(pawn),
      },
      children,
    };
  }

  /** Les tuiles, et les cibles ouvertes juste après leur tuile (toute la largeur). */
  renderTiles(game) {
    const player = me(game);
    const { open, isBusy } = this.state;
    const heroes = [...player.pawns].sort((a, b) => a.pawn - b.pawn);
    return heroes.flatMap((hero) => {
      const tile = this.renderTile(player, hero);
      const block = open === hero.pawn && this.blockOf(hero.pawn);
      if (!block) return [tile];
      return [tile, {
        tag: ChoiceList,
        key: `choices:${hero.pawn}`,
        props: { block, isBusy, onChoose: this.use, onPreview: this.props.onPreviewPower, onClose: this.close },
      }];
    });
  }

  render() {
    const { game } = this.state;
    const isShown = Boolean(game) && game.status === "playing";
    // Dernier moment pour le savoir : un élément retiré perd le focus.
    this.hadFocus = Boolean(this.section?.contains(document.activeElement));
    return {
      tag: "section",
      props: {
        id: "powers",
        class: "power-panel",
        "aria-labelledby": "powers-title",
        hidden: !isShown,
        ref: (element) => { this.section = element; },
      },
      children: isShown ? [
        { tag: "h2", props: { id: "powers-title", class: "power-panel__title" }, children: ["Pouvoirs des héros"] },
        { tag: "p", props: { class: "power-panel__intro" }, children: [INTRO] },
        { tag: "div", props: { class: "power-panel__tiles" }, children: this.renderTiles(game) },
      ] : [],
    };
  }
}
