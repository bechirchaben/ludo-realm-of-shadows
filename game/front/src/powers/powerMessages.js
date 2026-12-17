// Phrases des pouvoirs des héros : le bouton de chaque cible, puis le récit du
// pouvoir utilisé, pour le journal et les annonces. Module pur, vérifié par
// powerMessages.check.js. Elles disent seulement ce que le serveur a écrit
// (docs/api.md : `turn.powers` et l'événement `powerUsed`) : aucune règle n'est
// recalculée ici. Un pouvoir ne donne jamais de relance : rien à en dire.

import { POWERS } from "../config/constants.js";
import { findPlayer, me, pawnOf } from "../game/gameState.js";
import { captureSentences } from "../game/moveMessages.js";
import { characterName, ownedName, ownedNames } from "../game/pawnNames.js";
import { capitalize, plural } from "../utils/words.js";

const powerNames = new Map(POWERS.map(({ id, name }) => [id, name]));

/** Nom d'un pouvoir, ex. « Coup de bouclier ». */
export const powerName = (power) => powerNames.get(power) ?? "pouvoir";

/** Position actuelle d'un personnage désigné ({ playerId, pawn }). */
const progressOf = (game, { playerId, pawn }) => pawnOf(findPlayer(game, playerId), pawn).progress;

/** « (le Chevalier de Chloé résiste grâce à son armure) », ou rien. */
function resistNote(game, resisted) {
  if (resisted.length === 0) return "";
  const verb = resisted.length > 1 ? "résistent grâce à leur armure" : "résiste grâce à son armure";
  return ` (${ownedNames(game, resisted)} ${verb})`;
}

// --- Boutons ---

/** Coup de bouclier : recul de la cible, ce qu'elle capture et qui lui résiste. */
function shieldBashAction(game, target) {
  const distance = progressOf(game, target) - target.targetTo;
  const capture = target.captured.length > 0 ? ` et capturer ${ownedNames(game, target.captured)}` : "";
  return `repousser ${ownedName(game, target)} de ${plural(distance, "case")}${capture}`
    + resistNote(game, target.resisted);
}

/** Échange téléporté : avec qui, et où le Mage arrive par rapport à sa place. */
function swapAction(game, mage, target) {
  const gap = target.to - mage.progress;
  // Jamais 0 : le serveur refuse un échange sur la même case (docs/api.md, règle 14).
  const where = gap > 0 ? `${plural(gap, "case")} plus loin` : `${plural(-gap, "case")} en arrière`;
  return `échanger sa place avec ${ownedName(game, target)}, ${where}`;
}

/**
 * Bouton d'une cible, ex. « Chevalier : repousser le Mage de Bob de 3 cases et
 * capturer votre Voleur », « Mage : échanger sa place avec le Cheval de Bob, 4 cases
 * plus loin ».
 * @param {object} game
 * @param {{power: string, pawn: number}} power un élément de `turn.powers`
 * @param {object} target une de ses cibles
 */
export function powerChoiceText(game, { power, pawn }, target) {
  const player = me(game);
  const action = power === "swap"
    ? swapAction(game, pawnOf(player, pawn), target)
    : shieldBashAction(game, target);
  return `${characterName(player, pawn)}\u00a0: ${action}`;
}

// --- Récit ---

/**
 * Récit d'un pouvoir utilisé, ex. « Le Chevalier de Bob repousse votre Mage de
 * 3 cases (Coup de bouclier). Capture : … ».
 * @param {object} event événement `powerUsed` lu par api/responses.js
 * @param {object} game état qui le suit
 */
export function describePower(event, game) {
  const actor = capitalize(ownedName(game, { playerId: event.playerId, pawn: event.pawn }));
  const target = ownedName(game, event.target);
  const name = powerName(event.power);
  if (event.power === "swap") return `${actor} échange sa place avec ${target} (${name}).`;
  const distance = plural(event.targetFrom - event.targetTo, "case");
  return [
    `${actor} repousse ${target} de ${distance} (${name}).`,
    ...captureSentences(game, event.captured, event.resisted),
  ].join(" ");
}

