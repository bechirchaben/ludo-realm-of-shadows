// Phrases des cartes Jour : choix et boutons, nombre de cartes, effets du tour et récit des
// événements de cartes, pour le journal et les annonces. Module pur, vérifié par
// cardMessages.check.js. Elles disent seulement ce que le serveur a écrit
// (docs/api.md, « Cartes Jour ») : aucune règle n'est recalculée ici.
// Information cachée : une carte n'est nommée que si le serveur l'a envoyée, donc
// seulement à celui qui la pioche (ou au voleur et au volé, voir powerMessages.js).

import { squareNumber } from "../board/pawnPath.js";
import { findPlayer } from "../game/gameState.js";
import { captureSentences } from "../game/moveMessages.js";
import { ownedName } from "../game/pawnNames.js";
import { pushChoice } from "../powers/powerMessages.js";
import { listOf, plural } from "../utils/words.js";
import { cardName } from "./cardList.js";

/** Nombre de cartes d'une main, ex. « aucune carte », « 2 cartes ». */
export const handCountText = (count) => (count === 0 ? "aucune carte" : plural(count, "carte"));

/** Ce qui attend un joueur maudit (liste des joueurs). */
export const CURSED_TEXT = "Lancer maudit\u00a0: prochain lancer divisé par 2";

// --- Blocs et boutons : un bloc par carte, titré une fois (cardList.js : prompt, button) ---

/** Titre du bloc d'une carte : « Lancer maudit : choisissez l'adversaire », ou son seul nom. */
export const cardBlockTitle = (card) => (card.prompt ? `${card.name}\u00a0: ${card.prompt}` : card.name);

// Texte d'un bouton, selon ce qu'on choisit : la face, rien, un joueur, un personnage.
const CHOICE_TEXTS = Object.freeze({
  face: (game, card, face) => String(face),
  none: (game, card) => card.button,
  player: (game, card, { playerId }) => findPlayer(game, playerId).name,
  pawn: (game, card, target) => pushChoice(game, target),
  square: (game, card, square) => `Case ${squareNumber(square)}`,
});

/**
 * Bouton court, sous le titre du bloc : « 4 », « Rejouer un tour complet après
 * celui-ci », « Bob », « Mage de Bob, 2 cases et capturer votre Voleur ».
 * @param {object} game
 * @param {object} card carte de cards/cardList.js
 * @param {number|object} [choice] face, ou cible de `turn.cards`
 */
export const cardChoiceText = (game, card, choice) => CHOICE_TEXTS[card.choice](game, card, choice);

// --- Effets en cours ---

/**
 * Effets des cartes sur le tour en cours, à montrer près du tour (texte, pas
 * seulement une couleur). Vide s'il n'y en a pas.
 * @returns {string[]}
 */
export function turnEffects(game) {
  const { turn } = game;
  if (!turn) return [];
  const effects = [];
  if (turn.bonus) effects.push("Tour en plus (Sprint double)");
  if (turn.loadedFace !== null) effects.push(`Dé pipé\u00a0: prochain lancer à ${turn.loadedFace}`);
  if (turn.sprintPending) effects.push("Sprint double\u00a0: un tour en plus suivra");
  return effects;
}

// --- Récit ---

/** « Vous » ou le pseudo, et les tournures qui vont avec. */
function subjectOf(game, playerId) {
  const player = findPlayer(game, playerId);
  const isYou = player.id === game.you;
  return { isYou, name: isYou ? "Vous" : player.name };
}

// Raison d'une pioche, à la fin de la phrase.
const DRAW_CAUSES = Object.freeze({ capture: " (capture)", turn: "", start: "" });

/** Pioche : le nom des cartes seulement si le serveur me les a envoyées. */
function describeDraw(event, game) {
  const { isYou, name } = subjectOf(game, event.playerId);
  const cause = DRAW_CAUSES[event.reason] ?? "";
  const verb = event.reason === "start" ? (isYou ? "recevez" : "reçoit") : (isYou ? "piochez" : "pioche");
  if (isYou && event.cards) return `Vous ${verb} ${listOf(event.cards.map(cardName))}${cause}.`;
  const count = event.count === 1 ? "une carte" : plural(event.count, "carte");
  return `${name} ${verb} ${count}${cause}.`;
}

// Ce que fait chaque carte jouée, après « Vous jouez Dé pipé ».
const PLAYED_ENDINGS = Object.freeze({
  loadedDice: ({ face }, game, isYou) => (isYou
    ? ` et choisissez ${face} pour votre prochain lancer.`
    : ` et choisit ${face} pour son prochain lancer.`),
  doubleSprint: (event, game, isYou) => (isYou
    ? "\u00a0: vous rejouerez un tour complet après celui-ci."
    : " et rejouera un tour complet après celui-ci."),
  cursedRoll: (event, game) => {
    const isTargetYou = event.target.playerId === game.you;
    const whom = isTargetYou ? "vous" : findPlayer(game, event.target.playerId).name;
    return ` sur ${whom}\u00a0: ${isTargetYou ? "votre" : "son"} prochain lancer sera divisé par 2.`;
  },
  forcePush: (event, game) => [
    `\u00a0: ${ownedName(game, event.target)} recule de ${plural(event.targetFrom - event.targetTo, "case")}.`,
    ...captureSentences(game, event.captured, event.resisted),
  ].join(" "),
});

/** Carte jouée, visible de tous, ex. « Bob joue Lancer maudit sur vous : … ». */
function describePlay(event, game) {
  const { isYou, name } = subjectOf(game, event.playerId);
  const start = `${name} ${isYou ? "jouez" : "joue"} ${cardName(event.card)}`;
  return `${start}${PLAYED_ENDINGS[event.card](event, game, isYou)}`;
}

/**
 * Récit d'un événement de cartes.
 * @param {object} event événement lu par cards/cardResponse.js
 * @param {object} game état qui le suit
 * @returns {string|null} null si ce n'est pas un événement de cartes
 */
export function describeCardEvent(event, game) {
  switch (event.type) {
    case "cardDrawn":
      return describeDraw(event, game);
    case "cardPlayed":
      return describePlay(event, game);
    case "deckShuffled":
      return `La défausse est mélangée\u00a0: le Paquet Jour a de nouveau ${plural(event.count, "carte")}.`;
    case "bonusTurn": {
      const { isYou, name } = subjectOf(game, event.playerId);
      return isYou ? "Vous commencez votre tour en plus (Sprint double)."
        : `${name} commence son tour en plus (Sprint double).`;
    }
    default:
      return null;
  }
}
