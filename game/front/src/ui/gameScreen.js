// Écran de partie. Il crée l'état partagé de CETTE partie (game/gameStore.js) et
// branche ce qui le remplit : la synchronisation avec le serveur, la file
// d'événements et les commandes du joueur. Les panneaux, placés par gameLayout.js,
// lisent cet état et appellent les `actions` ci-dessous.

import { Component, followStore } from "../../../../framework-js/src/framework.js";
import { fetchState, leaveGame, rematchGame, sendAction, startGame } from "../api/apiClient.js";
import { createCardNews } from "../cards/cardNews.js";
import { ATTACKS_KEY, REDUCED_MOTION_QUERY } from "../config/constants.js";
import { leaveConsequence } from "../game/departure.js";
import { createEventPlayer } from "../game/eventPlayer.js";
import { me } from "../game/gameState.js";
import { createGameStore } from "../game/gameStore.js";
import { createGameSync } from "../game/gameSync.js";
import { createGameView } from "../game/gameView.js";
import { createTurnControls } from "../game/turnControls.js";
import { trapPromptText } from "../traps/trapMessages.js";
import { lowTimeText } from "../turn/countdown.js";
import { setPageTitle } from "./appHeader.js";
import { GameLayout } from "./gameLayout.js";

const LOST_CONNECTION = "Connexion perdue. Nouvelle tentative en cours…";

export class GameScreen extends Component {
  static propTypes = {
    session: "object", // { gameId, playerId, token, code }
    first: { type: ["object", "null"] }, // état déjà reçu ; null après un rechargement de la page
    onRematch: "function", // reçoit l'entrée dans une nouvelle partie
    onLeft: "function", // le joueur a quitté la partie
    onSessionLost: "function",
    onShown: "function", // l'écran est affiché
  };

  store = createGameStore();

  isBoardShown = false;

  constructor(props) {
    super(props);
    setPageTitle("Partie");
    const { store } = this;
    followStore(this, store, ({ game }) => ({ campId: game && me(game).camp }));

    const announce = (text) => store.setState({ announcement: { text } });
    const requestFocus = (on, pawn) => store.setState({ focus: { on, pawn } });
    const select = (label) => store.setState({ selection: `Case sélectionnée : ${label}` });

    const controls = createTurnControls({ store, send: (action) => this.sync.send(action), announce });
    this.eventPlayer = this.createPlayer(controls, announce);
    this.sync = this.createSync(announce);

    /** Ce que les panneaux peuvent demander. */
    this.actions = {
      announce,
      requestFocus,
      select,
      boardShown: () => { this.isBoardShown = true; },
      roll: controls.roll,
      play: controls.play,
      preview: controls.preview,
      usePower: controls.usePower,
      previewPower: controls.previewPower,
      playCard: controls.playCard,
      previewCard: controls.previewCard,
      /** Carte piège : la pose s'ouvre, le focus va au plateau, sur une case permise. */
      startTrap(card) {
        if (!controls.startTrap(card)) return;
        announce(trapPromptText(store.getState().controls.trap.name));
        requestFocus("board");
      },
      placeTrap: controls.placeTrap,
      cancelTrap: controls.cancelTrap,
      chooseSteal: controls.chooseSteal,
      start: this.sync.launch,
      askRematch: this.sync.rematch,
      onRematch: props.onRematch,
      leave: this.sync.leave,
      openLeave: () => store.setState({ leaveRequest: {} }),
      warnLowTime: (seconds) => announce(lowTimeText(seconds)),
      /** Case non jouable : son contenu est affiché sous le plateau et annoncé. */
      inspect(label) {
        select(label);
        announce(label);
      },
      chooseInPanel(pawns) {
        announce("Plusieurs personnages jouables sur cette case : choisissez dans la liste.");
        requestFocus("choice", pawns[0]);
      },
    };
  }

  createPlayer(controls, announce) {
    const reducedMotion = window.matchMedia(REDUCED_MOTION_QUERY);
    // Attaques reçues de cette partie, gardées par l'onglet (cards/attackNews.js).
    const memoryKey = `${ATTACKS_KEY}.${this.props.session.gameId}`;
    const news = createCardNews({
      store: this.store,
      load: () => sessionStorage.getItem(memoryKey),
      save: (text) => sessionStorage.setItem(memoryKey, text),
    });
    return createEventPlayer(createGameView({
      store: this.store,
      controls,
      announce,
      setTitle: setPageTitle,
      canAnimate: () => !document.hidden && !reducedMotion.matches,
      takesFocus: this.props.first !== null,
      news,
    }));
  }

  createSync(announce) {
    const { store } = this;
    const { session, onSessionLost, onLeft } = this.props;
    return createGameSync({
      fetchState: (since, signal) => fetchState(session, since, signal),
      sendAction: (action, signal) => sendAction(session, action, signal),
      startGame: (signal) => startGame(session, signal),
      leaveGame: (signal) => leaveGame(session, signal),
      rematchGame: (signal) => rematchGame(session, signal),
      onUpdate: (update) => {
        store.setState({ status: null, leaveText: leaveConsequence(update.game) });
        this.eventPlayer.push(update);
      },
      onConnectionChange(connected) {
        store.setState({ status: connected ? null : LOST_CONNECTION });
        announce(connected ? "Connexion rétablie." : LOST_CONNECTION);
        if (connected) store.setState(({ reconnections }) => ({ reconnections: reconnections + 1 }));
      },
      onSessionLost,
      onLeft,
    });
  }

  didMount() {
    // Les enfants sont montés d'abord. Sans plateau, rien ne démarre : App voit que
    // onShown n'est pas appelé et affiche un message.
    if (!this.isBoardShown) return;
    const { signal } = this;
    document.addEventListener("visibilitychange", this.handleVisibility, { signal });
    window.addEventListener("online", () => this.sync.refresh(), { signal });
    this.sync.start(this.props.first);
    this.props.onShown();
  }

  willUnmount() {
    this.sync.stop();
    this.eventPlayer.dispose();
  }

  /**
   * Onglet caché : on termine l'animation en cours. De retour : d'abord les
   * événements manqués (une attaque reçue, par exemple), puis l'état complet, pour un
   * minuteur exact même après une mise en veille. La seconde demande attend la
   * première (game/gameSync.js : une seule demande à la fois).
   */
  handleVisibility = () => {
    if (document.hidden) {
      this.eventPlayer.skip();
      return;
    }
    this.sync.refresh();
    this.sync.refresh({ full: true });
  };

  render() {
    const { store, actions } = this;
    return { tag: GameLayout, props: { store, actions, campId: this.state.campId } };
  }
}
