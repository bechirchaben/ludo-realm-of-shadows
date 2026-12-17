// Plateau de jeu. Il garde la place de chaque personnage, répond à la souris et au
// clavier, et fait glisser les personnages. Ce qui se voit est calculé par
// board/boardView.js : la page n'est jamais modifiée à la main.
//
// Un glissement se fait en 3 étapes :
//   1. avant le rendu, on note où le personnage est à l'écran (`slide`) ;
//   2. on change sa case dans l'état, et le framework l'affiche à sa nouvelle place ;
//   3. après le rendu, on l'anime depuis l'ancienne position (`didUpdate`).

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { isWithdrawn } from "../game/departure.js";
import { activePlayer, isMyTurn } from "../game/gameState.js";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel, stopLabel } from "./boardModel.js";
import { createStopGrid, isArrow, nextStop } from "./boardNavigation.js";
import { markMovable, movePawns, pawnKey, pawnsAt, syncPawns } from "./boardState.js";
import { Base, Cell } from "./boardView.js";
import { slideFrom } from "./pawnSlide.js";

const NO_CHOICES = [];

/** Ce que le plateau montre et qui vient tel quel du store. */
const readStore = ({ game, controls, targets }) => ({
  activeCampId: (game && activePlayer(game)?.camp) ?? null,
  isMyTurn: game !== null && isMyTurn(game),
  choices: controls.isBusy ? NO_CHOICES : controls.choices, // personnages jouables
  targets, // cases d'arrivée en aperçu
});

const isUnderPointer = ({ left, right, top, bottom }, { clientX, clientY }) =>
  clientX >= left && clientX <= right && clientY >= top && clientY <= bottom;

export class Board extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, controls, targets et slides
    onPlay: "function", // (numéro du personnage)
    onPreview: "function", // (numéro du personnage, ou null)
    onAmbiguous: "function", // (numéros) : plusieurs personnages jouables sur la case
    onInspect: "function", // (nom de la case) : case activée, sans personnage jouable
    onSelectionChange: "function", // (nom) : le contenu de la case activée a changé
    onShown: "function", // le plateau est prêt
  };

  model = buildBoardModel(buildBoardGeometry());

  grid = createStopGrid(this.model.stops);

  elements = new Map(); // case ou personnage → son élément, pour le focus et les mesures

  departures = new Map(); // glissements à lancer après le rendu : personnage → { from, ms }

  animations = []; // glissements lancés

  inspected = null; // dernière case activée

  hovered = null; // case sous la souris

  constructor(props) {
    super(props);
    this.state = {
      pawns: [], // boardState.js
      current: this.model.stops[0].place, // case atteinte avec la touche Tab
      isTooltipClosed: false, // infobulles fermées avec Échap
    };
    followStore(this, props.store, readStore);
  }

  didMount() {
    const { store, onShown } = this.props;
    const { signal } = this;
    this.seen = store.getState();
    // subscribe et pas followStore : deux demandes de glissement à la suite ne
    // donnent qu'un rendu, et la première serait perdue.
    store.subscribe(this.follow, { signal });
    // Sur tout le document : la souris peut survoler une case alors que le focus est
    // ailleurs. Fermer une infobulle au clavier : RGAA 10.13, WCAG 1.4.13.
    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") this.setState({ isTooltipClosed: true });
    }, { signal });
    onShown();
  }

  didUpdate() {
    for (const [key, { from, ms }] of this.departures) {
      this.animations.push(slideFrom(this.elements.get(key), from, ms));
    }
    this.departures.clear();
  }

  follow = ({ slides, game }) => {
    const before = this.seen;
    this.seen = { slides, game };
    if (slides !== before.slides) this.slide(slides);
    if (game !== before.game) this.showGame(game);
  };

  slide(slides) {
    for (const { campId, pawn, ms } of slides) {
      const key = pawnKey(campId, pawn);
      const element = this.elements.get(key);
      // Position à l'écran, glissement en cours compris.
      if (element) this.departures.set(key, { from: element.getBoundingClientRect(), ms });
    }
    this.setState(({ pawns }) => ({ pawns: movePawns(pawns, slides) }));
  }

  /** L'état du serveur a toujours le dernier mot, même si un personnage glissait. */
  showGame(game) {
    this.departures.clear();
    this.animations.forEach((animation) => animation.cancel());
    this.animations = [];
    const players = game.players.filter((player) => !isWithdrawn(player));
    this.setState(({ pawns }) => ({ pawns: syncPawns(pawns, players) }));
    if (this.inspected) this.props.onSelectionChange(this.nameOf(this.inspected));
  }

  /** Nom d'une case et de ce qu'elle contient. */
  nameOf = (stop) => stopLabel(stop, pawnsAt(this.state.pawns, stop.place));

  /** Case visée par un événement, ou null. */
  stopOf(event) {
    const place = event.target.closest("[data-place]")?.dataset.place;
    return this.model.stops.find((stop) => stop.place === place) ?? null;
  }

  /** Personnages d'une case que le joueur peut choisir maintenant. */
  movableAt(stop) {
    const { pawns, choices } = this.state;
    const content = stop ? pawnsAt(pawns, stop.place) : [];
    return markMovable(content, choices).filter((pawn) => pawn.movable);
  }

  /**
   * Personnage sous la souris. On compare les positions au lieu de lire
   * event.target : certains navigateurs donnent toujours le bouton entier.
   */
  pawnUnder = (event, pawns) =>
    pawns.find(({ key }) => isUnderPointer(this.elements.get(key).getBoundingClientRect(), event));

  makeCurrent({ place }) {
    if (place !== this.state.current) this.setState({ current: place });
  }

  openTooltips() {
    if (this.state.isTooltipClosed) this.setState({ isTooltipClosed: false });
  }

  handleKeydown = (event) => {
    // Les raccourcis avec modificateur restent au navigateur.
    if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    const stop = this.stopOf(event);
    if (!stop || !isArrow(event.key)) return;
    event.preventDefault(); // les flèches ne font pas défiler la page
    const next = nextStop(this.grid, stop, event.key);
    if (next) this.elements.get(next.place).focus();
  };

  /** Focus par Tab, par une flèche ou au clic : Tab ramènera à cette case. */
  handleFocus = (event) => {
    const stop = this.stopOf(event);
    if (stop) this.makeCurrent(stop);
    this.openTooltips();
    this.props.onPreview(this.movableAt(stop)[0]?.pawn ?? null);
  };

  /**
   * Souris, Entrée, Espace ou lecteur d'écran : une case est un bouton, le
   * navigateur envoie un « click » dans tous les cas.
   */
  handleClick = (event) => {
    const stop = this.stopOf(event);
    if (!stop) return;
    const { onPlay, onAmbiguous, onInspect } = this.props;
    this.makeCurrent(stop); // certains navigateurs ne donnent pas le focus au clic
    const movable = this.movableAt(stop);
    if (movable.length === 0) {
      this.inspected = stop;
      onInspect(this.nameOf(stop));
      return;
    }
    // detail vaut 0 quand le clic vient du clavier ou d'un lecteur d'écran.
    const pointed = event.detail > 0 ? this.pawnUnder(event, movable) : null;
    const chosen = movable.length === 1 ? movable[0] : pointed;
    if (chosen) onPlay(chosen.pawn);
    else onAmbiguous(movable.map(({ pawn }) => pawn));
  };

  /** Aperçu de la case d'arrivée du personnage survolé. */
  handlePointerMove = (event) => {
    const movable = this.movableAt(this.stopOf(event));
    const pawn = movable.length > 1 ? this.pawnUnder(event, movable) : movable[0];
    this.props.onPreview(pawn?.pawn ?? null);
  };

  clearPreview = () => this.props.onPreview(null);

  /** Après Échap, les infobulles restent fermées jusqu'à ce que la souris change de case. */
  handlePointerOver = (event) => {
    const stop = this.stopOf(event);
    if (stop !== this.hovered) this.openTooltips();
    this.hovered = stop;
  };

  /** Retient un élément sous un nom ; null : il a quitté la page. */
  keepElement = (name) => (element) => {
    if (element) this.elements.set(name, element);
    else this.elements.delete(name);
  };

  render() {
    const { pawns, choices, current, targets, activeCampId, isTooltipClosed } = this.state;
    const view = {
      pawns: markMovable(pawns, choices),
      current, targets, activeCampId, isMyTurn: this.state.isMyTurn, keepElement: this.keepElement,
    };
    return {
      tag: "div",
      props: {
        id: "board",
        class: isTooltipClosed ? "board board--tooltips-dismissed" : "board",
        role: "group",
        "aria-label": "Plateau de jeu",
        "aria-describedby": "board-help",
        // Cases de chaque côté de la ligne du milieu, plus large.
        style: `--side-cells: ${Math.floor(this.model.size / 2)}`,
        onKeydown: this.handleKeydown,
        onClick: this.handleClick,
        onFocusin: this.handleFocus,
        onFocusout: this.clearPreview,
        onPointermove: this.handlePointerMove,
        onPointerleave: this.clearPreview,
        onPointerover: this.handlePointerOver,
      },
      children: [
        ...this.model.cells.map((cell) => ({ tag: Cell, props: { cell, view } })),
        ...this.model.bases.map((base) => ({ tag: Base, props: { base, view } })),
      ],
    };
  }
}
