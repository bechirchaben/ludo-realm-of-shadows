// Pouvoirs que je peux utiliser maintenant, un bouton par cible. Module pur,
// vérifié par powerOptions.check.js. Tout vient de `turn.powers` (docs/api.md) :
// le serveur a déjà choisi les cibles permises et calculé leur résultat.

import { placeOf } from "../board/pawnPath.js";
import { canRoll, findPlayer, me, pawnOf } from "../game/gameState.js";
import { powerChoiceText } from "./powerMessages.js";

/**
 * Cases à montrer en aperçu : l'arrivée de la cible et, pour un échange, celle
 * du Mage (la place de la cible).
 */
function previewPlaces(game, { power, pawn }, target) {
  const places = [placeOf(findPlayer(game, target.playerId).camp, target.pawn, target.targetTo)];
  if (power === "swap") places.push(placeOf(me(game).camp, pawn, target.to));
  return places;
}

/**
 * @param {object} game état lu par api/responses.js
 * @returns {Array<{key: string, power: string, pawn: number,
 *   target: {playerId: number, pawn: number}, campId: string, characterId: string,
 *   text: string, places: string[]}>} vide si le serveur n'attend pas mon lancer
 */
export function powerOptions(game) {
  if (!canRoll(game)) return [];
  const player = me(game);
  return game.turn.powers.flatMap((power) => power.targets.map((target) => ({
    // Nom unique du bouton, ex. « swap:2:5:0 » (pouvoir, personnage, cible).
    key: `${power.power}:${power.pawn}:${target.playerId}:${target.pawn}`,
    power: power.power,
    pawn: power.pawn,
    target: { playerId: target.playerId, pawn: target.pawn },
    campId: player.camp,
    characterId: pawnOf(player, power.pawn).character,
    text: powerChoiceText(game, power, target),
    places: previewPlaces(game, power, target),
  })));
}
