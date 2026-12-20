// Commandes du joueur : lancer le dé, jouer une carte ou utiliser un pouvoir avant
// le lancer et choisir un personnage, depuis le panneau ou depuis le plateau. Une
// carte piège se pose en deux temps : sa carte ouvre la pose, puis une case du
// plateau est choisie parmi celles permises par le serveur (`turn.cards[].squares`). Après un Vol
// à la main pleine, la carte volée attend mon choix (`turn.stealChoice`) : le jeter, ou la
// garder en jetant une de mes cartes (action `stealChoice`, `drop`). Elles ne
// répondent que si l'écran montre le dernier état connu, si aucun envoi n'est en
// cours et si le serveur attend cette action de ce joueur. Ce qui est possible est
// écrit dans le store (champs `controls` et `targets`). Vérifié par
// turnControls.check.js.

import { ApiError } from "../api/apiErrors.js";
import { placeOf } from "../board/pawnPath.js";
import { cardOptions } from "../cards/cardOptions.js";
import { powerOptions } from "../powers/powerOptions.js";
import { pendingSteal, STEAL_WAIT_REASON } from "../steal/stealMessages.js";
import { trapRefusalText } from "../traps/trapMessages.js";
import { errorMessage, panelMessage } from "../ui/panelMessage.js";
import { isInteger } from "../utils/checks.js";
import { canRoll, me, pawnOf, playableMoves } from "./gameState.js";
import { choiceText } from "./moveMessages.js";

/** Bouton proposé sous ce nom dans des blocs (cartes ou pouvoirs), ou undefined. */
const findOption = (blocks, key) => blocks.flatMap(({ options }) => options).find((option) => option.key === key);

/** Blocs à afficher (ui/choiceList.js) : sans l'action ni l'aperçu, gardés ici. */
const shownBlocks = (blocks, campId) => blocks.map(({ options, ...block }) => ({
  ...block, campId, options: options.map(({ key, text }) => ({ key, text })),
}));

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
  let trapCard = null; // carte piège en cours de pose, ou null

  const isReady = () => game !== null && !playing && !sending;
  /** Déplacement que ce personnage peut faire maintenant, ou undefined. */
  const moveOf = (pawn) =>
    (isReady() ? playableMoves(game).find((move) => move.pawn === pawn) : undefined);
  /** Pouvoir proposé sous ce nom (voir powers/powerOptions.js), ou undefined. */
  const powerOf = (key) => (isReady() ? findOption(powerOptions(game), key) : undefined);
  /** Bouton de carte proposé sous ce nom (voir cards/cardOptions.js), ou undefined. */
  const cardOf = (key) => (isReady() ? findOption(cardOptions(game), key) : undefined);

  /** Bloc de la carte piège en cours de pose, s'il est encore proposé. */
  const trapBlock = () => (trapCard && isReady()
    ? cardOptions(game).find(({ key }) => key === trapCard) : undefined);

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
    const trap = trapBlock();
    const stolen = pendingSteal(game);
    if (!trap) trapCard = null; // jouée, ou plus proposée (tour fini)
    setControls({
      isBusy: false,
      canRoll: canRoll(game),
      // Le dé attend le choix de la carte volée : la raison est écrite sous le bouton.
      rollReason: stolen ? STEAL_WAIT_REASON : null,
      steal: stolen ? { card: stolen } : null,
      choices: playableMoves(game).map((move) => ({
        pawn: move.pawn,
        campId: player.camp,
        characterId: pawnOf(player, move.pawn).character,
        text: choiceText(game, move),
      })),
      powers: shownBlocks(powerOptions(game), player.camp),
      cards: shownBlocks(cardOptions(game), player.camp),
      // Pose d'un piège : les cases permises du plateau.
      trap: trap ? { card: trap.key, name: trap.name, places: trap.options.map(({ places }) => places[0]) } : null,
    });
  }

  /**
   * Envoie une action. `refusalText` : (message du serveur) → texte d'un refus
   * ILLEGAL_CARD, ou null pour le message habituel (pose d'un piège, règle 25).
   */
  async function act(action, refusalText = null) {
    const { version } = game;
    sending = true;
    setControls({ message: null });
    refresh();
    try {
      await send({ ...action, version });
    } catch (error) {
      const isRefused = refusalText !== null && error instanceof ApiError && error.code === "ILLEGAL_CARD";
      const text = isRefused ? refusalText(error.serverMessage) : null;
      const message = text
        ? panelMessage(text, game.version)
        : errorMessage(error, game.version, store.getState().reconnections);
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
    if (option) act({ type: "power", ...option.action });
  }

  /** Joue une carte : le corps exact de l'action `card` (docs/api.md), envoyé une fois. */
  function playCard(key) {
    const option = cardOf(key);
    if (option) act({ type: "card", ...option.action });
  }

  /**
   * Ouvre (ou referme) la pose de cette carte piège, si le serveur la propose.
   * @returns {boolean} vrai si la pose est ouverte
   */
  function startTrap(cardId) {
    trapCard = trapCard === cardId ? null : cardId;
    if (!trapBlock()) trapCard = null;
    setControls({ message: null });
    refresh();
    return trapCard !== null;
  }

  /** Pose le piège sur cette case du plateau, si le serveur la permet. Refus : on peut en choisir une autre. */
  function placeTrap(place) {
    const option = trapBlock()?.options.find(({ places }) => places[0] === place);
    if (option) act({ type: "card", ...option.action }, trapRefusalText);
  }

  /**
   * Vol à la main pleine : `drop` null jette la carte volée ; un indice de ma main garde
   * la carte volée et jette celle-ci. Seulement si le serveur attend ce choix.
   */
  function chooseSteal(drop) {
    const isValid = drop === null || isInteger(drop, 0, game.hand.length - 1);
    if (isReady() && pendingSteal(game) && isValid) act({ type: "stealChoice", drop });
  }

  function cancelTrap() {
    if (trapCard === null) return;
    trapCard = null;
    refresh();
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

  /** Aperçu d'une carte : où arrive le personnage repoussé (null, ou rien à montrer : aucun). */
  function previewCard(key) {
    const places = cardOf(key)?.places ?? [];
    store.setState({ targets: places.length > 0 ? places : NO_TARGETS });
  }

  return {
    roll,
    play,
    preview,
    usePower,
    previewPower,
    playCard,
    previewCard,
    startTrap,
    placeTrap,
    cancelTrap,
    chooseSteal,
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
