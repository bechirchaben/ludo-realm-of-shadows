// Phrases du Vol à la main pleine (docs/api.md, règle 39) : la raison qui bloque le dé,
// les textes de la fenêtre du choix et le journal (`stealResolved`). Module pur, vérifié
// par steal.check.js. La carte jetée n'est nommée qu'au Voleur ; la carte volée, au
// Voleur et au volé (le serveur ne l'envoie qu'à eux).

import { HAND_MAX } from "../config/constants.js";
import { cardName } from "../cards/cardList.js";
import { findPlayer, isMyTurn } from "../game/gameState.js";

/** Raison écrite sous « Lancer le dé » tant que le choix attend. */
export const STEAL_WAIT_REASON = "choisissez d'abord quoi faire de la carte volée";

export const STEAL_TITLE = "Main pleine : la carte volée";
export const STEAL_INTRO = `Vous avez déjà ${HAND_MAX} cartes. Jetez la carte volée, `
  + "ou gardez-la en jetant une de vos cartes.";
export const DROP_STOLEN = "Jeter la carte volée";
export const KEEP_TITLE = "Ou gardez-la et jetez une de vos cartes :";
export const KEEP_BUTTON = "Garder la carte volée et jeter celle-ci";

/** Carte volée qui attend MON choix, ou null. */
export const pendingSteal = (game) => (game && isMyTurn(game) ? game.turn.stealChoice?.card ?? null : null);

/** Noms des boutons pour les lecteurs d'écran : la carte en jeu y est dite. */
export const dropLabel = (stolen) => `${DROP_STOLEN} : ${cardName(stolen)}`;
export const keepLabel = (stolen, mine) => `Garder ${cardName(stolen)} et jeter ${cardName(mine)}`;

const TIMED_OUT = "Temps écoulé : la carte volée part à la défausse.";

/**
 * Journal d'un `stealResolved`.
 *   Voleur  « Vous gardez Dé pipé et jetez Sprint double. » / « Vous jetez la carte volée (Dé pipé). »
 *   volé    « Alice garde votre Dé pipé et jette une carte. » / « Alice jette votre Dé pipé. »
 *   autres  « Alice garde la carte volée et jette une carte. » / « Alice jette la carte volée. »
 *   temps écoulé, pour tous : « Temps écoulé : la carte volée part à la défausse. »
 */
export function describeStealResolved(event, game) {
  if (event.automatic) return TIMED_OUT;
  const stolen = event.stolen && cardName(event.stolen);
  if (event.playerId === game.you) {
    const kept = stolen ?? "la carte volée";
    if (!event.kept) return stolen ? `Vous jetez la carte volée (${stolen}).` : "Vous jetez la carte volée.";
    return event.dropped ? `Vous gardez ${kept} et jetez ${cardName(event.dropped)}.` : `Vous gardez ${kept} et jetez une carte.`;
  }
  const name = findPlayer(game, event.playerId)?.name ?? "Un joueur";
  // `stolen` n'est envoyé aux autres que s'ils sont le volé.
  const card = stolen ? `votre ${stolen}` : "la carte volée";
  return event.kept ? `${name} garde ${card} et jette une carte.` : `${name} jette ${card}.`;
}
