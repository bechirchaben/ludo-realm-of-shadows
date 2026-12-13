// DÉMONSTRATION — à remplacer par l'appel POST /api/games/{id}/actions
// (corps { "type": "roll", "version": … }, voir docs/api.md) ; le vrai dé est
// tiré par le serveur, qui l'enregistre dans l'historique des actions.
//
// En attendant le serveur, cette source renvoie une réponse qui a exactement
// la forme de la réponse 200 du contrat. Elle tire seulement la face et
// n'applique AUCUNE règle du jeu : pas de relance, pas de compte des 6, jamais
// de tour annulé ni de « aucun déplacement possible », toujours le même joueur.
// L'affichage la reçoit en paramètre (voir src/main.js) : on la remplacera par
// l'appel au serveur sans toucher à l'affichage.

import { DICE_FACES, DICE_DEMO_DELAY_MS, DICE_DEMO_PLAYER_ID } from "../config/constants.js";

// Un octet aléatoire vaut de 0 à 255. On ne garde que les valeurs sous le plus
// grand multiple de DICE_FACES (252 pour 6 faces) : chaque face a alors
// exactement la même chance (sinon les faces 1 à 4 sortiraient un peu plus).
const BYTE_VALUES = 256;
const UNBIASED_LIMIT = BYTE_VALUES - (BYTE_VALUES % DICE_FACES);

/** Face tirée uniformément entre 1 et DICE_FACES (générateur sûr du navigateur). */
function drawFace() {
  const byte = new Uint8Array(1);
  do {
    crypto.getRandomValues(byte);
  } while (byte[0] >= UNBIASED_LIMIT);
  return (byte[0] % DICE_FACES) + 1;
}

/**
 * Crée une source de lancers de démonstration.
 * @param {{delayMs?: number}} [options] attente simulée (0 pour les vérifications)
 * @returns {() => Promise<{
 *   roll: {face: number, extraRoll: boolean, sixesInARow: number, turnCancelled: boolean,
 *     noMovePossible: boolean},
 *   version: number, step: string, activePlayerId: number
 * }>}
 */
export function createDemoRollSource({ delayMs = DICE_DEMO_DELAY_MS } = {}) {
  // Version de l'état, tenue localement à la place du serveur.
  let version = 0;

  return function rollDice() {
    version += 1;
    const response = {
      roll: {
        face: drawFace(),
        extraRoll: false,
        sixesInARow: 0,
        turnCancelled: false,
        noMovePossible: false,
      },
      version,
      step: "move",
      activePlayerId: DICE_DEMO_PLAYER_ID,
    };
    return new Promise((resolve) => {
      setTimeout(() => resolve(response), delayMs);
    });
  };
}
