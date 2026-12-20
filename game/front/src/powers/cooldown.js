// Recharge des pouvoirs (docs/api.md, règle 38) : le compteur `cooldown` de chaque héros,
// sa lecture et ses phrases. Module pur, vérifié par steal/steal.check.js. Le serveur
// compte ; l'écran montre le nombre reçu (3, 2, 1, puis de nouveau disponible).

import { CHARACTERS, COOLDOWN_MAX } from "../config/constants.js";
import { expect } from "../api/readHelpers.js";
import { isInteger } from "../utils/checks.js";
import { plural } from "../utils/words.js";

const characterNames = new Map(CHARACTERS.map(({ id, name }) => [id, name]));

/** `cooldown` d'un héros ; absent (serveur d'avant la recharge) : 0. */
export function readCooldown(cooldown) {
  if (cooldown === undefined) return 0;
  expect(isInteger(cooldown, 0, COOLDOWN_MAX), "recharge d'un pouvoir");
  return cooldown;
}

/** État écrit sur la tuile en recharge, ex. « Recharge : encore 2 tours ». */
export const cooldownText = (turns) => `Recharge : encore ${plural(turns, "tour")}`;

/** Nom complet de la tuile, ex. « Mage : Échange téléporté en recharge, encore 2 tours ». */
export const cooldownLabel = (hero, powerName, turns) =>
  `${hero} : ${powerName} en recharge, encore ${plural(turns, "tour")}`;

/**
 * Compteurs d'un autre joueur, pour la liste des joueurs : « Mage : recharge 2 », dans
 * l'ordre des héros. Liste vide si aucun pouvoir ne recharge.
 * @param {{pawns: Array<{pawn: number, character: string, cooldown: number}>}} player
 */
export const cooldownNotes = (player) => [...player.pawns]
  .sort((a, b) => a.pawn - b.pawn)
  .filter(({ cooldown }) => cooldown > 0)
  .map(({ character, cooldown }) => `${characterNames.get(character)} : recharge ${cooldown}`);
