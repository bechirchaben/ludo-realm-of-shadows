// Commandes du joueur : lancer le dé, utiliser un pouvoir avant le lancer et
// choisir un personnage, depuis le panneau ou depuis le plateau. Elles ne
// répondent que si l'écran montre le dernier état connu, si aucun envoi n'est en
// cours et si le serveur attend cette action de ce joueur. Ce qui est possible est
// écrit dans le store (champs `controls` et `targets`). Vérifié par
// turnControls.check.js.

import { placeOf } from "../board/pawnPath.js";
import { powerOptions } from "../powers/powerOptions.js";
import { errorMessage } from "../ui/panelMessage.js";
import { canRoll, me, pawnOf, playableMoves } from "./gameState.js";
import { choiceText } from "./moveMessages.js";

// Aucun aperçu. Toujours la même liste : le plateau n'est redessiné que si l'aperçu change.
const NO_TARGETS = Object.freeze([]);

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
  /** Pouvoir proposé sous ce nom (voir powers/powerOptions.js), ou undefined. */
  const powerOf = (key) => (isReady() ? powerOptions(game).find((option) => option.key === key) : undefined);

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
      powers: powerOptions(game).map(({ key, campId, characterId, text }) => ({ key, campId, characterId, text })),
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

  function usePower(key) {
    const option = powerOf(key);
    if (option) act({ type: "power", power: option.power, pawn: option.pawn, target: option.target });
  }

  /** Aperçu de la case d'arrivée, donnée par le serveur (null : aucun personnage). */
  function preview(pawn) {
    const move = moveOf(pawn);
    store.setState({ targets: move ? [placeOf(me(game).camp, pawn, move.to)] : NO_TARGETS });
  }

  /** Aperçu d'un pouvoir : où arrivent la cible et, pour un échange, le Mage (null : aucun). */
  function previewPower(key) {
    store.setState({ targets: powerOf(key)?.places ?? NO_TARGETS });
  }

  return {
    roll,
    play,
    preview,
    usePower,
    previewPower,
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
