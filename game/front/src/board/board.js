// Plateau de jeu. Il garde la place de chaque personnage, répond à la souris et au
// clavier, et fait glisser les personnages. Ce qui se voit est calculé par
// board/boardView.js : la page n'est jamais modifiée à la main.
//
// Un glissement se fait en 3 étapes :
//   1. avant le rendu, on note où le personnage est à l'écran (`slide`) ;
//   2. on change sa case dans l'état, et le framework l'affiche à sa nouvelle place ;
//   3. après le rendu, on l'anime depuis l'ancienne position (`didUpdate`).
//
// Pendant la pose d'un piège (game/turnControls.js), une case permise activée à la
// souris ou au clavier pose le piège ; une autre case dit qu'elle n'est pas permise.
// Un héros pris dans un piège s'enfonce ou tremble, ou sa case clignote (pawnHit.js).

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { isWithdrawn } from "../game/departure.js";
import { activePlayer, isMyTurn } from "../game/gameState.js";
import { boardLabel, phaseClasses, phaseShift } from "../night/nightBoard.js";
import { trapMarks, trapNotes } from "../traps/trapBoard.js";
import { NOT_A_SPOT_TEXT } from "../traps/trapMessages.js";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel, stopLabel } from "./boardModel.js";
import { createStopGrid, isArrow, nextStop } from "./boardNavigation.js";
import { markMovable, movePawns, pawnKey, pawnsAt, syncPawns } from "./boardState.js";
import { Base, Cell } from "./boardView.js";
import { playHit } from "./pawnHit.js";
import { slideFrom } from "./pawnSlide.js";

const NO_CHOICES = [];
const NO_PLACES = [];
const NO_TRAPS = [];

// Infobulle affichée (components/_board-stop.scss) : case survolée ou qui a le focus, non vide.
const SHOWN_TOOLTIP = ".board__stop:is(:hover, :focus-visible) > .board__tooltip:not(:empty)";

/** Ce que le plateau montre et qui vient tel quel du store. */
const readStore = ({ game, controls, targets }) => ({
  trapSpots: controls.trap?.places ?? NO_PLACES, // pose d'un piège : cases permises
  traps: game?.traps ?? NO_TRAPS, // mes pièges posés
  activeCampId: (game && activePlayer(game)?.camp) ?? null,
  phase: game?.clock?.phase ?? null, // jour ou nuit (Tour Nocturne)
  isMyTurn: game !== null && isMyTurn(game),
  choices: controls.isBusy ? NO_CHOICES : controls.choices, // personnages jouables
  targets, // cases d'arrivée en aperçu
});

const isUnderPointer = ({ left, right, top, bottom }, { clientX, clientY }) =>
  clientX >= left && clientX <= right && clientY >= top && clientY <= bottom;

export class Board extends Component {
  static propTypes = {
    store: "object", // game/gameStore.js : game, controls, targets, slides et trapHit
    onPlay: "function", // (numéro du personnage)
    onPreview: "function", // (numéro du personnage, ou null)
    onAmbiguous: "function", // (numéros) : plusieurs personnages jouables sur la case
    onInspect: "function", // (nom de la case) : case activée, sans personnage jouable
    onPlaceTrap: "function", // (case du plateau) : pose d'un piège sur une case permise
    onSelectionChange: "function", // (nom) : le contenu de la case activée a changé
    onShown: "function", // le plateau est prêt
  };

  model = buildBoardModel(buildBoardGeometry());

  grid = createStopGrid(this.model.stops);

  elements = new Map(); // case ou personnage → son élément, pour le focus et les mesures

  departures = new Map(); // glissements à lancer après le rendu : personnage → { from, ms }

  animations = []; // glissements et pièges lancés, arrêtés quand l'état du serveur arrive

  inspected = null; // dernière case activée

  hovered = null; // case sous la souris

  constructor(props) {
    super(props);
    this.state = {
      pawns: [], // boardState.js
      current: this.model.stops[0].place, // case atteinte avec la touche Tab
      isTooltipClosed: false, // infobulles fermées avec Échap
      shift: null, // dernier passage du jour à la nuit ou retour (night/nightBoard.js)
    };
    followStore(this, props.store, readStore);
  }

  didMount() {
    const { store, onShown } = this.props;
    const { signal } = this;
    this.seen = store.getState();
    // Pose d'un piège qui commence : le focus va sur la première case permise.
    store.subscribe(({ focus }) => {
      if (focus?.on === "board" && focus !== this.seenFocus) this.focusTrapSpot(store.getState().controls.trap);
      this.seenFocus = focus;
    }, { signal });
    // subscribe et pas followStore : deux demandes de glissement à la suite ne
    // donnent qu'un rendu, et la première serait perdue.
    store.subscribe(this.follow, { signal });
    // Sur tout le document : la souris peut survoler une case alors que le focus est
    // ailleurs. Fermer une infobulle au clavier : RGAA 10.13, WCAG 1.4.13.
    // Une infobulle visible fermée : Échap a servi, la pose d'un piège n'est pas annulée.
    document.addEventListener("keydown", (event) => {
      if (event.key !== "Escape") return;
      if (!this.state.isTooltipClosed && this.root?.querySelector(SHOWN_TOOLTIP)) event.preventDefault();
      this.setState({ isTooltipClosed: true });
    }, { signal });
    onShown();
  }

  didUpdate(oldProps, oldState) {
    const shift = phaseShift(oldState.phase, this.state.phase);
    if (shift) this.setState({ shift });
    for (const [key, { from, ms }] of this.departures) {
      this.animations.push(slideFrom(this.elements.get(key), from, ms));
    }
    this.departures.clear();
  }

  follow = ({ slides, trapHit, game }) => {
    const before = this.seen;
    this.seen = { slides, trapHit, game };
    if (slides !== before.slides) this.slide(slides);
    if (trapHit && trapHit !== before.trapHit) this.hit(trapHit);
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

  /**
   * Héros pris dans un piège. Le clignotement de sa case n'est pas arrêté par l'état
   * du serveur, qui arrive juste après lui : il ne déplace rien et s'arrête seul.
   */
  hit({ campId, pawn, place, motion, ms }) {
    const isFlash = motion === "flash";
    const element = this.elements.get(isFlash ? place : pawnKey(campId, pawn));
    if (!element) return;
    const animations = playHit(element, motion, ms);
    if (!isFlash) this.animations.push(...animations);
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

  /** Ce que le plateau sait des pièges : mes pièges, et les cases permises d'une pose. */
  trapView() {
    return { marks: trapMarks(this.state.traps), spots: this.state.trapSpots };
  }

  /** Nom d'une case et de ce qu'elle contient. */
  nameOf = (stop) => stopLabel(stop, pawnsAt(this.state.pawns, stop.place), trapNotes(stop.place, this.trapView()));

  focusTrapSpot(trap) {
    const element = trap && this.elements.get(trap.places[0]);
    if (element) element.focus();
  }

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
    const { onPlay, onAmbiguous, onInspect, onPlaceTrap } = this.props;
    this.makeCurrent(stop); // certains navigateurs ne donnent pas le focus au clic
    const { trapSpots } = this.state;
    if (trapSpots.length > 0) {
      if (trapSpots.includes(stop.place)) onPlaceTrap(stop.place);
      else onInspect(`${this.nameOf(stop)}. ${NOT_A_SPOT_TEXT}`);
      return;
    }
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
    const { pawns, choices, current, targets, activeCampId, isTooltipClosed, trapSpots, phase, shift } = this.state;
    const view = {
      pawns: markMovable(pawns, choices),
      current, targets, activeCampId, isMyTurn: this.state.isMyTurn, keepElement: this.keepElement,
      traps: this.trapView(),
    };
    return {
      tag: "div",
      props: {
        id: "board",
        class: ["board", isTooltipClosed && "board--tooltips-dismissed", trapSpots.length > 0 && "board--placing",
          ...phaseClasses(phase, shift)].filter(Boolean).join(" "),
        role: "group",
        "aria-label": boardLabel(phase),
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
        ref: (element) => { this.root = element; },
      },
      children: [
        ...this.model.cells.map((cell) => ({ tag: Cell, props: { cell, view } })),
        ...this.model.bases.map((base) => ({ tag: Base, props: { base, view } })),
      ],
    };
  }
}
