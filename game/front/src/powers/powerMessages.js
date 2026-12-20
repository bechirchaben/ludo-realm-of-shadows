// Phrases des pouvoirs des héros : le titre du bloc de chaque héros, le bouton de
// chaque cible, puis le récit du pouvoir utilisé, pour le journal et les annonces.
// Module pur, vérifié par powerMessages.check.js. Elles disent seulement ce que le serveur a écrit
// (docs/api.md : `turn.powers` et l'événement `powerUsed`) : aucune règle n'est
// recalculée ici. Un pouvoir ne donne jamais de relance : rien à en dire. La nuit
// (règles 33 et 35), le Coup de bouclier frappe à l'aveugle et l'Échange d'un adversaire
// est caché : chacun n'apprend que ce que le serveur lui a dit.

import { cardName } from "../cards/cardList.js";
import { POWERS } from "../config/constants.js";
import { findPlayer, me, pawnOf } from "../game/gameState.js";
import { captureSentences } from "../game/moveMessages.js";
import { SIDE_NAMES } from "../night/nightMessages.js";
import { characterName, ownedName, ownedNames, targetName } from "../game/pawnNames.js";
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

// --- Blocs et boutons : un bloc par héros, titré une fois, un bouton court par cible ---

// Ce qu'on choisit pour chaque pouvoir, après son nom dans le titre du bloc.
const POWER_PROMPTS = Object.freeze({
  shieldBash: "choisissez le héros à repousser",
  swap: "choisissez le héros",
  steal: "choisissez l'adversaire",
});

/** Nom d'un bloc, ex. « Mage, Échange téléporté ». */
export const powerBlockName = (game, { power, pawn }) => `${characterName(me(game), pawn)}, ${powerName(power)}`;

// Coup de bouclier à l'aveugle, la nuit : ce qu'on choisit, et les deux boutons.
const BLIND_PROMPT = "frappez devant ou derrière, à l'aveugle (vous ne saurez pas si vous touchez quelqu'un)";
export const SIDE_CHOICES = Object.freeze({ ahead: "Frapper devant", behind: "Frapper derrière" });

/** Titre d'un bloc, ex. « Mage, Échange téléporté : choisissez le héros ». */
export const powerBlockTitle = (game, power) =>
  `${powerBlockName(game, power)}\u00a0: ${power.blind ? BLIND_PROMPT : POWER_PROMPTS[power.power] ?? "choisissez"}`;

/**
 * Recul d'une cible (Coup de bouclier, Poussée de force), ce qu'elle capture et qui
 * lui résiste, ex. « Mage de Bob, 3 cases et capturer votre Voleur ».
 */
export function pushChoice(game, target) {
  const distance = progressOf(game, target) - target.targetTo;
  const capture = target.captured.length > 0 ? ` et capturer ${ownedNames(game, target.captured)}` : "";
  return `${targetName(game, target)}, ${plural(distance, "case")}${capture}${resistNote(game, target.resisted)}`;
}

/** Échange téléporté : avec qui, et où le Mage arrive, ex. « Cheval de Bob, 4 cases plus loin ». */
function swapChoice(game, mage, target) {
  const gap = target.to - mage.progress;
  // Jamais 0 : le serveur refuse un échange sur la même case (docs/api.md, règle 14).
  const where = gap > 0 ? `${plural(gap, "case")} plus loin` : `${plural(-gap, "case")} en arrière`;
  return `${targetName(game, target)}, ${where}`;
}

/**
 * Bouton d'une cible, sous le titre de son bloc : « Cheval de Bob, 3 cases »,
 * « Votre Cheval, 3 cases en arrière », « Bob » (Vol à la tire).
 * @param {object} game
 * @param {{power: string, pawn: number}} power un élément de `turn.powers`
 * @param {object} target une de ses cibles
 */
export function powerChoiceText(game, { power, pawn }, target) {
  const choices = {
    swap: () => swapChoice(game, pawnOf(me(game), pawn), target),
    steal: () => findPlayer(game, target.playerId).name,
  };
  return choices[power]?.() ?? pushChoice(game, target);
}

// --- Récit ---

/**
 * Vol à la tire : la carte volée n'est nommée qu'au voleur et au volé (le serveur
 * l'envoie seulement à eux, `stolen` null pour les autres).
 */
function describeSteal(event, game, actor) {
  const victim = findPlayer(game, event.target.playerId);
  const isVictim = victim.id === game.you;
  const isInvolved = isVictim || event.playerId === game.you;
  const card = isInvolved && event.stolen !== null ? `\u00a0: ${cardName(event.stolen)}` : "";
  const theft = isVictim ? "vous vole une carte" : `vole une carte à ${victim.name}`;
  return `${actor} ${theft} (${powerName(event.power)})${card}.`;
}

/**
 * Coup de bouclier à l'aveugle (règle 35). Celui qui frappe et les autres joueurs ne
 * savent pas s'il a touché ; seul le repoussé reçoit tout (`target`). Un joueur dont un
 * héros a été capturé par le repoussé le sait aussi (`captured`).
 */
function describeBlind(event, game, name) {
  if (event.playerId === game.you) {
    // `captured` : seulement mes héros capturés par le repoussé (il est retombé sur eux).
    const side = SIDE_NAMES[event.side];
    return [`Vous donnez un ${name} dans la nuit${side ? ` (${side})` : ""}.`, ...captureSentences(game, event.captured, [])].join(" ");
  }
  if (event.target?.playerId === game.you) {
    const actor = ownedName(game, { playerId: event.playerId, pawn: event.pawn });
    const distance = plural(event.targetFrom - event.targetTo, "case");
    return [
      `Dans la nuit, ${actor} repousse ${ownedName(game, event.target)} de ${distance} (${name}).`,
      ...captureSentences(game, event.captured, event.resisted),
    ].join(" ");
  }
  const player = findPlayer(game, event.playerId);
  return [`${player.name} donne un ${name} dans la nuit.`, ...captureSentences(game, event.captured, [])].join(" ");
}

/**
 * Récit d'un pouvoir utilisé, ex. « Le Chevalier de Bob repousse votre Mage de
 * 3 cases (Coup de bouclier). Capture : … ».
 * @param {object} event événement `powerUsed` lu par api/responses.js
 * @param {object} game état qui le suit
 */
export function describePower(event, game) {
  if (event.hidden) return `${findPlayer(game, event.playerId).name} fait un échange dans la nuit.`;
  if (event.blind) return describeBlind(event, game, powerName(event.power));
  const actor = capitalize(ownedName(game, { playerId: event.playerId, pawn: event.pawn }));
  const target = ownedName(game, event.target);
  const name = powerName(event.power);
  if (event.power === "swap") return `${actor} échange sa place avec ${target} (${name}).`;
  if (event.power === "steal") return describeSteal(event, game, actor);
  const distance = plural(event.targetFrom - event.targetTo, "case");
  return [
    `${actor} repousse ${target} de ${distance} (${name}).`,
    ...captureSentences(game, event.captured, event.resisted),
  ].join(" ");
}

