// Pouvoirs que je peux utiliser maintenant : un bloc par héros (un élément de
// `turn.powers`), titré une fois, avec un bouton court par cible. Module pur, vérifié
// par game/turnControls.check.js. Tout vient de `turn.powers` (docs/api.md) : le serveur
// a déjà choisi les cibles permises et calculé leur résultat. Même forme que les blocs
// des cartes (cards/cardOptions.js). La nuit, le Coup de bouclier n'a pas de cible : deux
// boutons, « Frapper devant » et « Frapper derrière » (`side`, règle 35).

import { placeBehind, placeOf } from "../board/pawnPath.js";
import { canRoll, findPlayer, me, pawnOf } from "../game/gameState.js";
import { powerBlockName, powerBlockTitle, powerChoiceText, SIDE_CHOICES } from "./powerMessages.js";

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
 * Coup à l'aveugle : un bouton par côté. L'aperçu montre la case frappée (celle devant,
 * ou derrière, son Chevalier), sans rien dire de ce qu'elle contient.
 */
function blindOptions(game, { power, pawn, sides }) {
  const { camp } = me(game);
  const { progress } = pawnOf(me(game), pawn);
  const struck = { ahead: placeOf(camp, pawn, progress + 1), behind: placeBehind(camp, pawn, progress) };
  return sides.map((side) => ({
    key: `${power}:${pawn}:${side}`,
    text: SIDE_CHOICES[side],
    action: { power, pawn, side },
    places: [struck[side]],
  }));
}

/** Un bouton par cible proposée par le serveur. */
const targetOptions = (game, power) => power.targets.map((target) => ({
  // Nom unique du bouton, ex. « swap:2:5:0 » (pouvoir, personnage, cible).
  key: `${power.power}:${power.pawn}:${target.playerId}:${target.pawn}`,
  text: powerChoiceText(game, power, target),
  action: { power: power.power, pawn: power.pawn, target: { playerId: target.playerId, pawn: target.pawn } },
  places: previewPlaces(game, power, target),
}));

/**
 * @param {object} game état lu par api/responses.js
 * @returns {Array<{key: string, name: string, title: string, icon: string, compact: boolean, blind: boolean,
 *   options: Array<{key: string, text: string, action: object, places: string[]}>}>} vide si
 *   le serveur n'attend pas mon lancer ; action : champs de l'action `power`
 */
export function powerOptions(game) {
  if (!canRoll(game)) return [];
  const player = me(game);
  return game.turn.powers.map((power) => ({
    key: `${power.power}:${power.pawn}`,
    name: powerBlockName(game, power),
    title: powerBlockTitle(game, power),
    icon: pawnOf(player, power.pawn).character,
    compact: false,
    blind: power.blind === true,
    options: power.blind ? blindOptions(game, power) : targetOptions(game, power),
  }));
}
