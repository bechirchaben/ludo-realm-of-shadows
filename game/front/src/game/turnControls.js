// Commandes du joueur : lancer le dé et choisir un personnage, depuis le
// panneau ou depuis le plateau. Elles ne répondent que si l'écran montre le
// dernier état connu, si aucun envoi n'est en cours et si le serveur attend
// cette action de ce joueur. Ce qui est possible est écrit dans le store
// (champs `controls` et `target`). Vérifié par turnControls.check.js.

import { placeOf } from "../board/pawnPath.js";
import { errorMessage } from "../ui/panelMessage.js";
import { canRoll, me, pawnOf, playableMoves } from "./gameState.js";
import { choiceText } from "./moveMessages.js";

/**
 * @param {{
 *   store: object,
 *   send: (action: object) => Promise<boolean>,
 *   announce: (message: string) => void
 * }} options store : game/gameStore.js ; send : lève une erreur en cas d'échec
 */
export function createTurnControls({ store, send, announce }) {
  let game = null;
  let playing = false;
  let sending = false;

  const isReady = () => game !== null && !playing && !sending;
  /** Déplacement que ce personnage peut faire maintenant, ou undefined. */
  const moveOf = (pawn) =>
    (isReady() ? playableMoves(game).find((move) => move.pawn === pawn) : undefined);

  const setControls = (change) =>
    store.setState(({ controls }) => ({ controls: { ...controls, ...change } }));

  /** Montre les commandes disponibles maintenant (aucune si occupé). */
  function refresh() {
    if (!game) return;
    preview(null);
    if (!isReady()) {
      setControls({ isBusy: true, canRoll: false });
      return;
    }
    const player = me(game);
    setControls({
      isBusy: false,
      canRoll: canRoll(game),
      choices: playableMoves(game).map((move) => ({
        pawn: move.pawn,
        campId: player.camp,
        characterId: pawnOf(player, move.pawn).character,
        text: choiceText(game, move),
      })),
    });
  }

  async function act(action) {
    const { version } = game;
    sending = true;
    setControls({ message: null });
    refresh();
    try {
      await send({ ...action, version });
    } catch (error) {
      const message = errorMessage(error, game.version, store.getState().reconnections);
      setControls({ message });
      if (message) announce(message.text);
    } finally {
      sending = false;
      refresh();
    }
  }

  function roll() {
    if (isReady() && canRoll(game)) act({ type: "roll" });
  }

  function play(pawn) {
    if (moveOf(pawn)) act({ type: "move", pawn });
  }

  /** Aperçu de la case d'arrivée, donnée par le serveur (null : aucun personnage). */
  function preview(pawn) {
    const move = moveOf(pawn);
    store.setState({ target: move ? placeOf(me(game).camp, pawn, move.to) : null });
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
    /**
     * L'écran montre le dernier état : commandes selon cet état. Le message d'un
     * refus ne vaut plus si la version a changé (ui/panelMessage.js).
     */
    resume(latestGame) {
      game = latestGame;
      playing = false;
      setControls({ version: game.version });
      refresh();
    },
  };
}
