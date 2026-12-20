// Pourquoi une carte de ma main ou le pouvoir d'un de mes héros ne peut pas servir
// maintenant : une raison écrite en toutes lettres, montrée sur la carte ou la tuile
// grisée. Module pur, vérifié par availability.check.js.
//
// Le serveur reste l'arbitre : ce qui est jouable, c'est ce qu'il propose dans
// `turn.cards` et `turn.powers` (docs/api.md). Ces raisons servent seulement à
// l'affichage ; elles sont déduites de l'état reçu, sans recalculer de règle.

import { HOME_FRONT } from "../config/constants.js";
import { findCard } from "../cards/cardList.js";
import { NIGHT_REASON } from "../night/nightMessages.js";
import { STEAL_WAIT_REASON } from "../steal/stealMessages.js";
import { isNight } from "../night/nightResponse.js";
import { isMyTurn, me, pawnOf } from "./gameState.js";

export const REASONS = Object.freeze({
  notYourTurn: "pas votre tour",
  afterRoll: "après le lancer",
  cardPlayed: "carte du tour déjà jouée",
  bonusTurn: "pas pendant un tour en plus",
  noCardTarget: "aucune cible possible",
  notNow: "pas maintenant",
  inStable: "héros à l'écurie",
  offCircuit: "pas sur le circuit",
  powerUsed: "pouvoir du tour déjà utilisé",
  noPowerTarget: "aucune cible à portée",
  night: NIGHT_REASON, // vise un héros adverse : refusé la nuit (règle 34)
  stealChoice: STEAL_WAIT_REASON, // une carte volée attend mon choix (règle 39)
});

/**
 * Le dé a-t-il déjà été lancé pendant ce tour ?
 *   "yes"     on attend le déplacement, ou une relance après un 6
 *   "unsure"  le dernier lancer de la partie est le mien : relance après une capture,
 *             ou début d'un tour en plus, ou les autres n'ont pas lancé. L'état ne
 *             permet pas de trancher (docs/api.md n'envoie pas cette information)
 *   "no"      sinon
 */
function rollState(game) {
  const { turn, lastRoll } = game;
  if (turn.step === "move" || turn.sixesInARow > 0) return "yes";
  return lastRoll?.playerId === turn.playerId ? "unsure" : "no";
}

/**
 * @param {object} game état lu par api/responses.js
 * @param {string} cardId une carte de ma main
 * @returns {string|null} null si le serveur propose cette carte maintenant
 */
export function cardReason(game, cardId) {
  const { turn } = game;
  if (!isMyTurn(game)) return REASONS.notYourTurn;
  if (turn.stealChoice) return REASONS.stealChoice;
  if (turn.cards.some(({ card }) => card === cardId)) return null;
  if (turn.cardPlayed) return REASONS.cardPlayed;
  const rolled = rollState(game);
  if (rolled === "yes") return REASONS.afterRoll;
  if (cardId === "doubleSprint" && turn.bonus) return REASONS.bonusTurn;
  if (isNight(game) && findCard(cardId)?.choice === "pawn") return REASONS.night;
  // Sans certitude sur le lancer, « aucune cible » pourrait être faux : raison neutre.
  if (rolled === "unsure") return REASONS.notNow;
  return findCard(cardId)?.kind === "attack" ? REASONS.noCardTarget : REASONS.notNow;
}

/**
 * @param {object} game état lu par api/responses.js
 * @param {number} pawn un de mes personnages (Chevalier, Mage ou Voleur)
 * @param {string} powerId son pouvoir (config/constants.js, POWERS)
 * @returns {string|null} null si le serveur propose ce pouvoir maintenant
 */
export function powerReason(game, pawn, powerId) {
  const { turn } = game;
  if (!isMyTurn(game)) return REASONS.notYourTurn;
  if (turn.stealChoice) return REASONS.stealChoice;
  if (turn.powers.some((power) => power.pawn === pawn)) return null;
  const { progress } = pawnOf(me(game), pawn);
  if (progress === null) return REASONS.inStable;
  if (progress > HOME_FRONT) return REASONS.offCircuit;
  if (turn.powerUsed) return REASONS.powerUsed;
  const rolled = rollState(game);
  if (rolled === "yes") return REASONS.afterRoll;
  if (powerId === "steal" && isNight(game)) return REASONS.night;
  return rolled === "unsure" ? REASONS.notNow : REASONS.noPowerTarget;
}
