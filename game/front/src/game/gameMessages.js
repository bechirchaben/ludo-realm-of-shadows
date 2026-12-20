// Phrases de la partie, pour le journal, les annonces et l'écran. Module pur.
// Elles disent seulement ce que le serveur a écrit dans les événements et l'état.
// Celles d'un déplacement sont dans moveMessages.js, celles d'un pouvoir dans
// powers/powerMessages.js, celles des cartes dans cards/cardMessages.js, celles des
// pièges dans traps/trapMessages.js, celles du Vol à la main pleine dans steal/stealMessages.js.

import { describeCardEvent } from "../cards/cardMessages.js";
import { MAX_PLAYERS, MIN_PLAYERS } from "../config/constants.js";
import { describeRoll } from "../dice/rollResponse.js";
import { rankLabel } from "../players/playerStats.js";
import { describePower } from "../powers/powerMessages.js";
import { describeTrapEvent } from "../traps/trapMessages.js";
import { ofName, plural } from "../utils/words.js";
import { departuresText, gameOverText } from "./departure.js";
import { activePlayer, canStart, findPlayer, isHost, isMyTurn } from "./gameState.js";
import { describeMove } from "./moveMessages.js";
import { describePhaseEvent } from "../night/nightMessages.js";
import { describeStealResolved } from "../steal/stealMessages.js";

/**
 * Phrase d'un événement.
 * @param {object} event événement lu par api/responses.js
 * @param {object} game état qui le suit (pour les noms)
 * @returns {string|null} null si le joueur est inconnu (déjà parti de la salle d'attente)
 */
export function describeEvent(event, game) {
  if (event.type === "left") return departuresText([event.name]);
  const player = findPlayer(game, event.playerId);
  if (!player) return null;
  const isYou = player.id === game.you;
  const { name } = player;
  switch (event.type) {
    case "joined":
      return isYou ? "Vous avez rejoint la partie." : `${name} a rejoint la partie.`;
    case "started":
      return `La partie commence à ${game.players.length} joueurs.`;
    case "rolled":
      return describeRoll(event, { name, isYou });
    case "moved":
      return describeMove(event, game);
    case "powerUsed":
      return describePower(event, game);
    case "cardDrawn":
    case "cardPlayed":
    case "deckShuffled":
    case "bonusTurn":
      return describeCardEvent(event, game);
    case "trapSet":
    case "trapTriggered":
    case "turnSkipped":
      return describeTrapEvent(event, game);
    case "phaseChanged":
      return describePhaseEvent(event);
    case "stealResolved":
      return describeStealResolved(event, game);
    case "timedOut":
      return isYou ? "Temps écoulé : votre tour est terminé." : `Temps écoulé pour ${name}.`;
    case "finished":
      if (event.rank === 1) {
        return isYou ? "Vous avez gagné la partie !" : `${name} a gagné la partie !`;
      }
      return isYou ? `Vous terminez ${rankLabel(event.rank)}.` : `${name} termine ${rankLabel(event.rank)}.`;
    case "gameOver":
      return gameOverText(game);
    case "rematch":
      return isYou ? "Vous avez relancé une partie." : `${name} relance une partie.`;
    default:
      return null;
  }
}

/**
 * Événement marquant, répété près du tour : capture, Chevalier qui résiste, arrivée,
 * pouvoir utilisé, carte jouée, tour en plus, piège déclenché, tour sauté, jour ou nuit, tour arrêté par un
 * troisième 6, temps écoulé, joueur classé, joueur parti en cours de partie.
 */
export function isHighlight(event) {
  switch (event.type) {
    case "powerUsed":
    case "cardPlayed":
    case "bonusTurn":
    case "trapTriggered":
    case "turnSkipped":
    case "phaseChanged":
      return true;
    case "moved":
      return event.arrived || event.captured.length > 0 || event.resisted.length > 0;
    case "rolled":
      return event.turnCancelled;
    case "left":
      return event.rank !== null;
    default:
      return event.type === "timedOut" || event.type === "finished";
  }
}

/** Salle d'attente, ex. « 2 joueurs sur 4 ». */
export const playerCount = (game) => `${plural(game.players.length, "joueur")} sur ${MAX_PLAYERS}`;

/** Salle d'attente : ce que l'hôte peut faire, ou qui les autres attendent. */
export function waitingAdvice(game) {
  if (!isHost(game)) {
    return `En attente ${ofName(findPlayer(game, game.hostId).name)}, qui lancera la partie.`;
  }
  if (!canStart(game)) return `Il faut au moins ${MIN_PLAYERS} joueurs pour lancer la partie.`;
  return game.players.length < MAX_PLAYERS
    ? "Vous pouvez lancer la partie ou attendre d'autres joueurs."
    : "Tout le monde est là : vous pouvez lancer la partie.";
}

/**
 * Phrase pour celui qui devient l'hôte, parce que le précédent est parti.
 * @param {object|null} before état précédent
 * @param {object} after
 * @returns {string|null}
 */
export function newHostMessage(before, after) {
  const becameHost = before?.status === "waiting" && after.status === "waiting"
    && !isHost(before) && isHost(after);
  if (!becameHost) return null;
  return canStart(after)
    ? "Vous pouvez maintenant lancer la partie."
    : `C'est maintenant vous qui lancerez la partie, dès qu'il y aura ${MIN_PLAYERS} joueurs.`;
}

/**
 * Annonce de la salle d'attente, seulement si le conseil a changé : l'hôte est
 * prévenu une fois qu'il peut lancer, pas à chaque arrivée.
 * @param {object|null} before état précédent
 * @param {object} after
 * @returns {string|null}
 */
export function waitingAnnouncement(before, after) {
  if (after.status !== "waiting") return null;
  const newHost = newHostMessage(before, after);
  if (newHost) return newHost;
  const advice = waitingAdvice(after);
  return before?.status === "waiting" && waitingAdvice(before) === advice ? null : advice;
}

/** À qui de jouer : titre du panneau. */
export function turnTitle(game) {
  if (game.status === "finished") return "Partie terminée";
  if (isMyTurn(game)) return "À vous de jouer";
  const active = activePlayer(game);
  return active ? `Au tour ${ofName(active.name)}` : "En attente des joueurs";
}

// Avant mon lancer, rien de proposé : ce qui a déjà été pris pendant ce tour.
const USED_TEXTS = Object.freeze({
  both: "Carte et pouvoir du tour joués\u00a0: lancez le dé.",
  card: "Carte du tour jouée\u00a0: lancez le dé.",
  power: "Pouvoir du tour utilisé\u00a0: lancez le dé.",
});

/**
 * Avant mon lancer : une carte ou un pouvoir sont-ils proposés, ou ceux du tour
 * sont-ils déjà pris ? Une relance n'en propose pas : rien de plus à en dire.
 */
function rollInstruction({ powers, powerUsed, cards, cardPlayed }) {
  const hasCards = cards.length > 0;
  const hasPowers = powers.length > 0;
  if (hasCards && hasPowers) return "Lancez le dé, ou jouez d'abord une carte ou un pouvoir.";
  if (hasCards) return "Lancez le dé, ou jouez d'abord une carte.";
  if (hasPowers) return "Lancez le dé, ou utilisez d'abord un pouvoir.";
  if (cardPlayed && powerUsed) return USED_TEXTS.both;
  if (cardPlayed) return USED_TEXTS.card;
  return powerUsed ? USED_TEXTS.power : "Lancez le dé.";
}

/** Ce que le serveur attend maintenant. */
export function turnInstruction(game) {
  if (!game.turn) return "";
  const { step, face } = game.turn;
  if (isMyTurn(game)) {
    return step === "move"
      ? `Vous avez fait ${face} : choisissez un personnage.`
      : rollInstruction(game.turn);
  }
  const { name } = activePlayer(game);
  return step === "move" ? `${name} choisit un personnage (${face}).` : `${name} doit lancer le dé.`;
}

/**
 * Annonce du tour, seulement s'il y a du nouveau : nouveau joueur ou, pour soi, un
 * personnage à choisir. Une relance est déjà dite par l'événement qui la donne.
 * @param {object|null} before état précédent
 * @param {object} after
 * @returns {string|null}
 */
export function turnAnnouncement(before, after) {
  if (!after.turn) return null;
  const mine = isMyTurn(after);
  const samePlayer = before?.turn?.playerId === after.turn.playerId;
  if (!samePlayer) {
    return mine ? `À vous de jouer. ${turnInstruction(after)}` : `${turnTitle(after)}.`;
  }
  const mustChoose = before.turn.step !== "move" && after.turn.step === "move";
  return mine && mustChoose ? "Choisissez un personnage." : null;
}
