// Phrases des pièges (docs/regles.md, « Pièges ») : pose, déclenchement, tour sauté,
// pour le journal, les annonces, la liste des joueurs, le plateau et la fenêtre
// « Vous avez été touché ! ». Module pur, vérifié par traps.check.js. Elles disent
// seulement ce que le serveur a écrit. Information cachée : la carte et la case d'un
// piège ne sont nommées que pour celui qui l'a posé, jusqu'à son déclenchement.

import { squareNumber } from "../board/pawnPath.js";
import { cardName } from "../cards/cardList.js";
import { findPlayer } from "../game/gameState.js";
import { characterName, ownedName } from "../game/pawnNames.js";
import { capitalize, ofName, plural } from "../utils/words.js";

/** Ce qui attend un joueur tombé dans une Fosse piégée (liste des joueurs). */
export const SKIP_TEXT = "Perdra son prochain tour (Fosse piégée)";

/** Message du serveur (422 ILLEGAL_CARD, docs/api.md règle 25) : un autre joueur a déjà caché un piège sur la case. */
export const TRAP_TAKEN_SERVER_TEXT = "Un piège est déjà caché sur cette case.";

/** Ce que l'écran affiche alors : la même chose, et quoi faire. */
export const TRAP_TAKEN_TEXT = "Un piège est déjà caché sur cette case. Choisissez-en une autre.";

/**
 * Texte d'un refus ILLEGAL_CARD pendant une pose : celui de la règle 25 avec la consigne,
 * sinon le message du serveur tel quel, ou null s'il n'en a pas (message habituel).
 * @param {string|null} serverMessage
 */
export const trapRefusalText = (serverMessage) =>
  (serverMessage === TRAP_TAKEN_SERVER_TEXT ? TRAP_TAKEN_TEXT : serverMessage);

/** Consigne pendant la pose, ex. « Fosse piégée : choisissez la case du piège… ». */
export const trapPromptText = (name) =>
  `${name}\u00a0: choisissez la case du piège sur le plateau (Échap pour annuler).`;

/** Case activée pendant la pose, mais où le serveur ne permet pas de poser. */
export const NOT_A_SPOT_TEXT = "Cette case n'est pas permise pour le piège. Choisissez une case encadrée.";

/** Ajouté au nom d'une case permise pendant la pose (lecteurs d'écran). */
export const TRAP_SPOT_NOTE = "case permise pour le piège";

/** Ajouté au nom d'une case où j'ai caché un piège, ex. « votre Fosse piégée ». */
export const myTrapNote = (card) => `votre ${cardName(card)}`;

/** « Vous » ou le pseudo. */
function subjectOf(game, playerId) {
  const player = findPlayer(game, playerId);
  return { isYou: player.id === game.you, name: player.name };
}

/** Le piège et son poseur : « votre Fosse piégée », « la Case à pics d'Alice ». */
function trapOf(game, { ownerId, card }) {
  if (ownerId === game.you) return `votre ${cardName(card)}`;
  const owner = findPlayer(game, ownerId);
  return owner ? `la ${cardName(card)} ${ofName(owner.name)}` : `une ${cardName(card)}`;
}

/** Cases reculées sur une Case à pics (5, ou moins près du départ). */
const recoilText = (event) => plural(event.from - event.to, "case");

/** Déclenchement, visible de tous. */
function describeTriggered(event, game) {
  // La nuit, les autres joueurs ne savent ni quel héros ni où (`hidden`, règle 33).
  if (event.hidden) {
    const { name } = subjectOf(game, event.playerId);
    return `Un héros ${ofName(name)} tombe dans un piège${event.turnLost ? `\u00a0: ${name} perd son prochain tour` : ""}.`;
  }
  const victim = capitalize(ownedName(game, { playerId: event.playerId, pawn: event.pawn }));
  const { isYou, name } = subjectOf(game, event.playerId);
  if (event.turnLost) {
    const loss = isYou ? "votre tour s'arrête et vous passerez le prochain" : `${name} perd son prochain tour`;
    return `${victim} tombe dans ${trapOf(game, event)}\u00a0: ${loss}.`;
  }
  return `${victim} tombe sur ${trapOf(game, event)} et recule de ${recoilText(event)}.`;
}

/**
 * Récit d'un événement de pièges (journal et annonces).
 * @param {object} event événement lu par traps/trapResponse.js
 * @param {object} game état qui le suit
 * @returns {string|null} null si ce n'est pas un événement de pièges
 */
export function describeTrapEvent(event, game) {
  const { isYou, name } = subjectOf(game, event.playerId);
  switch (event.type) {
    case "trapSet":
      // La carte et la case ne sont envoyées qu'à moi, quand c'est mon piège.
      return isYou && event.card
        ? `Vous posez une ${cardName(event.card)} sur la case ${squareNumber(event.square)}.`
        : `${name} pose un piège.`;
    case "trapTriggered":
      return describeTriggered(event, game);
    case "turnSkipped":
      return isYou ? "Vous passez ce tour (Fosse piégée)." : `${name} passe son tour (Fosse piégée).`;
    default:
      return null;
  }
}

/**
 * Phrase de la fenêtre « Vous avez été touché ! », pour la victime : qui l'avait posé
 * et ce qui lui arrive, ex. « Votre Mage est tombé dans la Fosse piégée d'Alice : votre
 * tour s'arrête et votre prochain tour sera sauté. »
 */
export function trapStory(event, game) {
  const victim = findPlayer(game, event.playerId);
  const hero = victim ? characterName(victim, event.pawn) : "personnage";
  if (event.turnLost) {
    return `Votre ${hero} est tombé dans ${trapOf(game, event)}\u00a0: `
      + "votre tour s'arrête et votre prochain tour sera sauté.";
  }
  return `Votre ${hero} est tombé sur ${trapOf(game, event)}\u00a0: il recule de ${recoilText(event)}.`;
}
