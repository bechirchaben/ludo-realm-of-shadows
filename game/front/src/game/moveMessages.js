// Phrases d'un déplacement : son aperçu, sur le bouton du choix, et son récit, pour
// le journal et les annonces. Module pur, vérifié par moveMessages.check.js. Elles
// disent seulement ce que le serveur a écrit (docs/api.md : `turn.moves` et
// l'événement `moved`) : aucune règle n'est recalculée ici. La nuit, le déplacement d'un
// adversaire est caché (`hidden`) et une capture est une surprise (`night`, ajouté par
// game/gameView.js : c'était la nuit quand il a eu lieu).

import { homeNumber } from "../board/pawnPath.js";
import { FINISH_PROGRESS, HOME_FRONT, HOME_PATH_START } from "../config/constants.js";
import { SHADOW_NOTE, SHADOW_STORY } from "../night/nightMessages.js";
import { capitalize, plural } from "../utils/words.js";
import { findPlayer, me, pawnOf } from "./gameState.js";
import { characterName, ownedName, ownedNames } from "./pawnNames.js";

/** Recul depuis l'entrée du couloir, ex. « 2 cases ». */
const stepsBack = (to) => plural(HOME_FRONT - to, "case");

// Saut d'obstacle du Cheval (règle 12) : dans le récit, puis sur le bouton du choix.
const JUMP_SENTENCE = "Il saute par-dessus un blocage (Saut d'obstacle).";
const JUMP_ACTION = " en sautant le blocage";
const JUMP_NOTE = " (pouvoir du tour)";

// --- Récit ---

/** Recul, selon son départ : déjà devant le couloir, ou avant. */
function describeBounce({ from, to }) {
  if (from === HOME_FRONT) return `est devant le couloir et recule de ${stepsBack(to)}`;
  const end = to === from ? "revient à sa place" : `recule de ${stepsBack(to)}`;
  return `va jusqu'à l'entrée du couloir, puis ${end}`;
}

function describePath(event) {
  const { from, to } = event;
  if (event.arrived) return "est arrivé dans la Zone de Victoire !";
  if (from === null) return "sort de l'écurie.";
  if (event.bounced) return `${describeBounce(event)}.`;
  if (to === HOME_PATH_START) return "entre dans le couloir, case 1.";
  if (to > HOME_PATH_START) return `avance à la case ${homeNumber(to)} du couloir.`;
  return `avance de ${plural(to - from, "case")}${event.trot ? " au trot" : ""}${event.shadow ? SHADOW_STORY : ""}.`;
}

/**
 * Ce qui arrive aux autres sur la case d'arrivée : captures, Chevaliers qui résistent.
 * Aussi pour le personnage repoussé par un Coup de bouclier.
 * @returns {string[]} phrases, aucune s'il ne se passe rien
 */
export function captureSentences(game, captured, resisted) {
  const sentences = [];
  if (captured.length > 0) sentences.push(`Capture : ${ownedNames(game, captured)}, retour à l'écurie.`);
  if (resisted.length > 0) {
    const resists = resisted.length > 1 ? "résistent grâce à leur armure" : "résiste grâce à son armure";
    sentences.push(`${capitalize(ownedNames(game, resisted))} ${resists}.`);
  }
  return sentences;
}

/** La nuit, une capture est une surprise, ex. « Il capture le Mage de Bob dans la nuit. » */
function nightCaptures(game, captured, resisted) {
  const surprise = captured.length > 0 ? [`Il capture ${ownedNames(game, captured)} dans la nuit.`] : [];
  return [...surprise, ...captureSentences(game, [], resisted)];
}

/** Qui bouge : « Bob déplace un héros. » quand la nuit le cache (sauf une arrivée). */
function describeMover(event, game) {
  if (event.hidden && !event.arrived) return `${findPlayer(game, event.playerId).name} déplace un héros.`;
  return `${capitalize(ownedName(game, event))} ${describePath(event)}`;
}

/**
 * Récit d'un déplacement : trajet, saut, capture, Chevalier qui résiste, relance.
 * @param {object} event événement `moved` lu par api/responses.js (`night` : pendant la nuit)
 * @param {object} game état qui le suit ; celui qui joue en fait partie
 */
export function describeMove(event, game) {
  const sentences = [describeMover(event, game)];
  if (event.jump) sentences.push(JUMP_SENTENCE);
  const captures = event.night ? nightCaptures : captureSentences;
  sentences.push(...captures(game, event.captured, event.resisted));
  if (event.extraRoll) {
    const isYou = event.playerId === game.you;
    sentences.push(isYou ? "Vous relancez le dé." : `${findPlayer(game, event.playerId).name} relance.`);
  }
  return sentences.join(" ");
}

// --- Aperçu ---

function choiceAction(from, { to, bounced, trot, shadow }) {
  if (from === null) return "sortir de l'écurie";
  if (bounced && from === HOME_FRONT) return `reculer de ${stepsBack(to)}`;
  if (bounced) {
    const end = to === from ? "revenir à sa place" : `reculer de ${stepsBack(to)}`;
    return `avancer, puis ${end}`;
  }
  if (to === FINISH_PROGRESS) return `arriver à la case ${homeNumber(to)}`;
  if (to === HOME_PATH_START) return "entrer dans le couloir";
  if (to > HOME_PATH_START) return `aller à la case ${homeNumber(to)} du couloir`;
  return `avancer de ${plural(to - from, "case")}${trot ? " (trot)" : ""}${shadow ? SHADOW_NOTE : ""}`;
}

/**
 * Bouton d'un de mes personnages jouables, ex. « Cheval : avancer de 4 cases (trot)
 * et capturer le Mage de Bob », ou « Cheval : avancer de 5 cases en sautant le
 * blocage (pouvoir du tour) ».
 * @param {object} game
 * @param {object} move un élément de `turn.moves`
 */
export function choiceText(game, move) {
  const player = me(game);
  const action = choiceAction(pawnOf(player, move.pawn).progress, move) + (move.jump ? JUMP_ACTION : "");
  const capture = move.captured.length > 0 ? ` et capturer ${ownedNames(game, move.captured)}` : "";
  return `${characterName(player, move.pawn)}\u00a0: ${action}${capture}${move.jump ? JUMP_NOTE : ""}`;
}
