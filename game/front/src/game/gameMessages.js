// Phrases de la partie, pour le journal, les annonces et l'écran. Module pur.
// Elles disent seulement ce que le serveur a écrit dans les événements et l'état.

import { homeNumber, previewMove } from "../board/pawnPath.js";
import {
  CHARACTERS, FINISH_PROGRESS, HOME_FRONT, HOME_PATH_START, MAX_PLAYERS, MIN_PLAYERS,
} from "../config/constants.js";
import { describeRoll } from "../dice/rollResponse.js";
import { rankLabel } from "../players/playerStats.js";
import { departuresText, gameOverText } from "./departure.js";
import { activePlayer, canStart, findPlayer, isHost, isMyTurn, pawnOf } from "./gameState.js";

const characterNames = new Map(CHARACTERS.map(({ id, name }) => [id, name]));

/** « de Bob », « d'Alice ». */
export const ofName = (name) => (/^[aeiouàâäéèêëîïôöùûü]/i.test(name) ? `d'${name}` : `de ${name}`);

const plural = (count, word) => `${count} ${word}${count > 1 ? "s" : ""}`;

/** Recul depuis l'entrée du couloir, ex. « 2 cases ». */
const stepsBack = (to) => plural(HOME_FRONT - to, "case");

/** Nom du personnage d'un joueur, ex. « Cheval ». */
export const characterName = (player, pawnNumber) =>
  characterNames.get(pawnOf(player, pawnNumber)?.character) ?? "personnage";

/** « le Mage de Bob », ou « votre Mage ». */
function capturedName(game, { playerId, pawn }) {
  const owner = findPlayer(game, playerId);
  if (!owner) return "un personnage";
  const name = characterName(owner, pawn);
  return owner.id === game.you ? `votre ${name}` : `le ${name} ${ofName(owner.name)}`;
}

/** Recul, selon son départ : déjà devant le couloir, ou avant. */
function describeBounce({ from, to }) {
  if (from === HOME_FRONT) return `est devant le couloir et recule de ${stepsBack(to)}`;
  const end = to === from ? "revient à sa place" : `recule de ${stepsBack(to)}`;
  return `va jusqu'à l'entrée du couloir, puis ${end}`;
}

function describeMove(event, game, player, isYou) {
  const name = characterName(player, event.pawn);
  const subject = isYou ? `Votre ${name}` : `Le ${name} ${ofName(player.name)}`;
  let sentence;
  if (event.arrived) {
    sentence = `${subject} est arrivé dans la Zone de Victoire !`;
  } else if (event.from === null) {
    sentence = `${subject} sort de l'écurie.`;
  } else if (event.bounced) {
    sentence = `${subject} ${describeBounce(event)}.`;
  } else if (event.to === HOME_PATH_START) {
    sentence = `${subject} entre dans le couloir, case 1.`;
  } else if (event.to > HOME_PATH_START) {
    sentence = `${subject} avance à la case ${homeNumber(event.to)} du couloir.`;
  } else {
    sentence = `${subject} avance de ${plural(event.to - event.from, "case")}.`;
  }
  if (event.captured.length === 0) return sentence;
  const captured = event.captured.map((item) => capturedName(game, item)).join(" et ");
  return `${sentence} Capture : ${captured}, retour à l'écurie.`;
}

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
      return describeMove(event, game, player, isYou);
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
 * Événement marquant, répété près du tour : capture, arrivée, tour arrêté par un
 * troisième 6, temps écoulé, joueur classé, joueur parti en cours de partie.
 */
export function isHighlight(event) {
  switch (event.type) {
    case "moved":
      return event.arrived || event.captured.length > 0;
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

/** Ce que le serveur attend maintenant. */
export function turnInstruction(game) {
  if (!game.turn) return "";
  const { step, face } = game.turn;
  if (isMyTurn(game)) {
    return step === "move"
      ? `Vous avez fait ${face} : choisissez un personnage.`
      : "Lancez le dé.";
  }
  const { name } = activePlayer(game);
  return step === "move" ? `${name} choisit un personnage (${face}).` : `${name} doit lancer le dé.`;
}

/**
 * Annonce du tour, seulement s'il y a du nouveau : nouveau joueur, ou même
 * joueur qui doit relancer après un déplacement. Pour soi, aussi le choix.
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
  if (before.turn.step === after.turn.step) return null;
  if (after.turn.step === "move") return mine ? "Choisissez un personnage." : null;
  return mine ? "Vous relancez le dé." : `${activePlayer(after).name} relance.`;
}

/** Ce que fera un personnage jouable avec cette face (aperçu). */
function choiceAction(progress, face) {
  const move = previewMove(progress, face);
  if (!move) return "jouer";
  const { to, bounced } = move;
  if (progress === null) return "sortir de l'écurie";
  if (bounced && progress === HOME_FRONT) return `reculer de ${stepsBack(to)}`;
  if (bounced) {
    const end = to === progress ? "revenir à sa place" : `reculer de ${stepsBack(to)}`;
    return `avancer, puis ${end}`;
  }
  if (to === FINISH_PROGRESS) return `arriver à la case ${homeNumber(to)}`;
  if (to === HOME_PATH_START) return "entrer dans le couloir";
  if (to > HOME_PATH_START) return `aller à la case ${homeNumber(to)} du couloir`;
  return `avancer de ${plural(face, "case")}`;
}

/** Action d'un personnage jouable, sur son bouton. */
export const choiceText = (player, pawnNumber, face) =>
  `${characterName(player, pawnNumber)}\u00a0: ${choiceAction(pawnOf(player, pawnNumber).progress, face)}`;
