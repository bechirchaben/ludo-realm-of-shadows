// Noms des personnages dans les phrases de la partie : « votre Mage », « le Cheval
// de Bob ». Module pur, partagé par moveMessages.js et powers/powerMessages.js.

import { CHARACTERS_BY_ID } from "../config/constants.js";
import { listOf, ofName } from "../utils/words.js";
import { findPlayer, pawnOf } from "./gameState.js";

/** Nom du personnage d'un joueur, ex. « Cheval ». */
export const characterName = (player, pawnNumber) =>
  CHARACTERS_BY_ID.get(pawnOf(player, pawnNumber)?.character)?.name ?? "personnage";

/**
 * « le Mage de Bob », ou « votre Mage ».
 * @param {object} game
 * @param {{playerId: number, pawn: number}} ref
 */
export function ownedName(game, { playerId, pawn }) {
  const owner = findPlayer(game, playerId);
  if (!owner) return "un personnage";
  const name = characterName(owner, pawn);
  return owner.id === game.you ? `votre ${name}` : `le ${name} ${ofName(owner.name)}`;
}

/**
 * Personnage visé, sans article, pour un bouton court : « Mage de Bob », « Votre Mage ».
 * @param {object} game
 * @param {{playerId: number, pawn: number}} ref
 */
export function targetName(game, { playerId, pawn }) {
  const owner = findPlayer(game, playerId);
  if (!owner) return "Personnage";
  const name = characterName(owner, pawn);
  return owner.id === game.you ? `Votre ${name}` : `${name} ${ofName(owner.name)}`;
}

/** Plusieurs personnages, ex. « le Mage de Bob et votre Voleur ». */
export const ownedNames = (game, refs) => listOf(refs.map((ref) => ownedName(game, ref)));
