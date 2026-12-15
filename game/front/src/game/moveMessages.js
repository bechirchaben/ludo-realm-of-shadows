// Phrases d'un déplacement : son aperçu, sur le bouton du choix, et son récit, pour
// le journal et les annonces. Module pur, vérifié par moveMessages.check.js. Elles
// disent seulement ce que le serveur a écrit (docs/api.md : `turn.moves` et
// l'événement `moved`) : aucune règle n'est recalculée ici.

import { homeNumber } from "../board/pawnPath.js";
import { CHARACTERS, FINISH_PROGRESS, HOME_FRONT, HOME_PATH_START } from "../config/constants.js";
import { capitalize, listOf, ofName, plural } from "../utils/words.js";
import { findPlayer, me, pawnOf } from "./gameState.js";

const characterNames = new Map(CHARACTERS.map(({ id, name }) => [id, name]));

/** Recul depuis l'entrée du couloir, ex. « 2 cases ». */
const stepsBack = (to) => plural(HOME_FRONT - to, "case");

/** Nom du personnage d'un joueur, ex. « Cheval ». */
const characterName = (player, pawnNumber) =>
  characterNames.get(pawnOf(player, pawnNumber)?.character) ?? "personnage";

/** « le Mage de Bob », ou « votre Mage ». */
function ownedName(game, { playerId, pawn }) {
  const owner = findPlayer(game, playerId);
  if (!owner) return "un personnage";
  const name = characterName(owner, pawn);
  return owner.id === game.you ? `votre ${name}` : `le ${name} ${ofName(owner.name)}`;
}

/** Plusieurs personnages, ex. « le Mage de Bob et votre Voleur ». */
const ownedNames = (game, pawns) => listOf(pawns.map((item) => ownedName(game, item)));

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
  return `avance de ${plural(to - from, "case")}${event.trot ? " au trot" : ""}.`;
}

/**
 * Récit d'un déplacement : trajet, capture, Chevalier qui résiste, relance.
 * @param {object} event événement `moved` lu par api/responses.js
 * @param {object} game état qui le suit ; celui qui joue en fait partie
 */
export function describeMove(event, game) {
  const { captured, resisted } = event;
  const sentences = [`${capitalize(ownedName(game, event))} ${describePath(event)}`];
  if (captured.length > 0) sentences.push(`Capture : ${ownedNames(game, captured)}, retour à l'écurie.`);
  if (resisted.length > 0) {
    const resists = resisted.length > 1 ? "résistent grâce à leur armure" : "résiste grâce à son armure";
    sentences.push(`${capitalize(ownedNames(game, resisted))} ${resists}.`);
  }
  if (event.extraRoll) {
    const isYou = event.playerId === game.you;
    sentences.push(isYou ? "Vous relancez le dé." : `${findPlayer(game, event.playerId).name} relance.`);
  }
  return sentences.join(" ");
}

// --- Aperçu ---

function choiceAction(from, { to, bounced, trot }) {
  if (from === null) return "sortir de l'écurie";
  if (bounced && from === HOME_FRONT) return `reculer de ${stepsBack(to)}`;
  if (bounced) {
    const end = to === from ? "revenir à sa place" : `reculer de ${stepsBack(to)}`;
    return `avancer, puis ${end}`;
  }
  if (to === FINISH_PROGRESS) return `arriver à la case ${homeNumber(to)}`;
  if (to === HOME_PATH_START) return "entrer dans le couloir";
  if (to > HOME_PATH_START) return `aller à la case ${homeNumber(to)} du couloir`;
  return `avancer de ${plural(to - from, "case")}${trot ? " (trot)" : ""}`;
}

/**
 * Bouton d'un de mes personnages jouables, ex. « Cheval : avancer de 4 cases (trot)
 * et capturer le Mage de Bob ».
 * @param {object} game
 * @param {object} move un élément de `turn.moves`
 */
export function choiceText(game, move) {
  const player = me(game);
  const action = choiceAction(pawnOf(player, move.pawn).progress, move);
  const capture = move.captured.length > 0 ? ` et capturer ${ownedNames(game, move.captured)}` : "";
  return `${characterName(player, move.pawn)}\u00a0: ${action}${capture}`;
}
