// Racine de l'application. Son état dit quel écran montrer : la partie si une
// session est ouverte dans cet onglet, sinon l'accueil.

import { Component } from "../../../../framework-js/src/framework.js";
import { clearSession, loadSession, saveSession } from "../api/session.js";
import { codeFromUrl } from "../lobby/entryRules.js";
import { HomeScreen } from "../lobby/homeScreen.js";
import { GameScreen } from "./gameScreen.js";

const SESSION_LOST = "Cette partie n'est plus accessible depuis cet onglet. "
  + "Créez une partie ou rejoignez-en une autre.";

const LEFT = "Vous avez quitté la partie.";

/**
 * État de départ, lu dans l'adresse et dans l'onglet (page rechargée) :
 *   session  partie de cet onglet, ou null à l'accueil ;
 *   first    état reçu en entrant dans la partie, ou null après un rechargement ;
 *   code     code du lien d'invitation, proposé à l'accueil ;
 *   notice   message montré à l'accueil, ou null.
 */
function readStart() {
  const code = codeFromUrl(window.location.href);
  const session = loadSession();
  // Un lien d'invitation vers une autre partie passe avant la session gardée.
  const resumes = session && (!code || code === session.code);
  return { session: resumes ? session : null, first: null, code, notice: null };
}

export class App extends Component {
  static propTypes = { onFatalError: "function" };

  state = readStart();

  // Session de l'écran affiché (null : l'accueil) ; undefined avant le premier.
  shownSession = undefined;

  didMount() {
    this.checkScreen();
  }

  didUpdate() {
    this.checkScreen();
  }

  /**
   * Chaque écran appelle onShown à la fin de son didMount. S'il ne l'a pas fait,
   * c'est qu'il a échoué : le framework a écrit l'erreur dans la console, mais la
   * page montre encore l'ancien écran, ou un écran incomplet.
   */
  checkScreen() {
    if (this.shownSession === this.state.session) return;
    this.props.onFatalError(new Error("Un écran n'a pas pu s'afficher : voir l'autre erreur de la console."));
  }

  /** Création, arrivée ou relance acceptée par le serveur. */
  enterGame = ({ token, playerId, game, events }) => {
    const session = { gameId: game.id, playerId, token, code: game.code };
    saveSession(session);
    // Le code du lien d'invitation a servi : on le retire de l'adresse.
    window.history.replaceState(null, "", window.location.pathname);
    this.setState({ session, first: { game, events } });
  };

  leaveGame(notice) {
    clearSession();
    this.setState({ session: null, first: null, code: "", notice });
  }

  render() {
    const { session, first, code, notice } = this.state;
    const onShown = () => {
      this.shownSession = session;
    };
    if (!session) {
      return { tag: HomeScreen, props: { code, notice, onEnter: this.enterGame, onShown } };
    }
    return {
      tag: GameScreen,
      key: session.token, // autre session (relance) : un écran neuf, pas l'ancien mis à jour
      props: {
        session,
        first,
        onRematch: this.enterGame,
        onLeft: () => this.leaveGame(LEFT),
        onSessionLost: () => this.leaveGame(SESSION_LOST),
        onShown,
      },
    };
  }
}
