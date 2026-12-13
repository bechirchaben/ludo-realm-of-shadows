// Commandes du joueur : lancer le dé et choisir un personnage, depuis le
// panneau ou depuis le plateau. Elles ne répondent que si l'écran montre le
// dernier état connu, si aucun envoi n'est en cours et si le serveur attend
// cette action de ce joueur.

import { actionErrorMessage, NetworkError } from "../api/apiErrors.js";
import { placeOf, previewProgress } from "../board/pawnPath.js";
import { canRoll, me, pawnOf, playablePawns } from "./gameState.js";
import { choiceText } from "./gameMessages.js";

/**
 * @param {{
 *   send: (action: object) => Promise<boolean>,
 *   dicePanel: object, pawnLayer: object,
 *   announce: (message: string) => void
 * }} options
 */
export function createTurnControls({ send, dicePanel, pawnLayer, announce }) {
  let game = null;
  let playing = false;
  let sending = false;
  let disposed = false;
  // Vrai si le message affiché parle d'un serveur qui ne répond pas.
  let showsNetworkError = false;

  const isReady = () => game !== null && !playing && !sending && !disposed;
  const canPlay = (pawn) => isReady() && playablePawns(game).includes(pawn);

  /** Montre les commandes disponibles maintenant (aucune si occupé). */
  function refresh() {
    if (disposed || !game) return;
    preview(null);
    const player = me(game);
    if (!isReady()) {
      dicePanel.setBusy(true);
      pawnLayer.setMovable(player.camp, []);
      return;
    }
    const pawns = playablePawns(game);
    dicePanel.setRollable(canRoll(game));
    pawnLayer.setMovable(player.camp, pawns);
    dicePanel.setChoices(pawns.map((pawn) => ({
      pawn,
      campId: player.camp,
      characterId: pawnOf(player, pawn).character,
      text: choiceText(player, pawn, game.turn.face),
    })));
  }

  function showMessage(message, isNetworkError = false) {
    showsNetworkError = isNetworkError;
    dicePanel.showMessage(message);
  }

  async function act(action) {
    const { version } = game;
    sending = true;
    showMessage(null);
    refresh();
    try {
      await send({ ...action, version });
    } catch (error) {
      const message = actionErrorMessage(error);
      if (message && !disposed) {
        showMessage(message, error instanceof NetworkError);
        announce(message);
      }
    } finally {
      sending = false;
      refresh();
    }
  }

  function roll() {
    if (isReady() && canRoll(game)) act({ type: "roll" });
  }

  function play(pawn) {
    if (canPlay(pawn)) act({ type: "move", pawn });
  }

  /** Aperçu de la case d'arrivée d'un personnage jouable (null : aucun). */
  function preview(pawn) {
    if (pawn === null || !canPlay(pawn)) {
      pawnLayer.showTarget(null);
      return;
    }
    const player = me(game);
    const target = previewProgress(pawnOf(player, pawn).progress, game.turn.face);
    pawnLayer.showTarget(placeOf(player.camp, pawn, target));
  }

  return {
    roll,
    play,
    preview,
    /** Des événements se jouent : commandes en attente. */
    pause() {
      playing = true;
      refresh();
    },
    /** L'écran montre le dernier état : commandes selon cet état. */
    resume(latestGame) {
      // Le message d'un refus reste jusqu'à ce que la partie avance.
      if (latestGame.version !== game?.version) showMessage(null);
      game = latestGame;
      playing = false;
      refresh();
    },
    /** Le serveur répond de nouveau : le message de panne ne vaut plus. */
    connectionRestored() {
      if (showsNetworkError) showMessage(null);
    },
    dispose() {
      disposed = true;
    },
  };
}
