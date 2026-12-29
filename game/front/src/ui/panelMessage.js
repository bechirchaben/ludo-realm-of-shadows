// Message sous les boutons d'un panneau (refus du serveur, panne, lien copié…).
// Il cesse de valoir quand la partie avance et, s'il parle d'un serveur qui ne
// répond pas, quand la connexion revient. Module pur, vérifié par
// panelMessage.check.js.

import { actionErrorMessage, ServerUnreachableError } from "../api/apiErrors.js";

/**
 * @param {string} text
 * @param {number} version version de la partie au moment du message
 */
export const panelMessage = (text, version) => ({ text, version, reconnections: null });

/**
 * Message d'un envoi en échec.
 * @param {number} version
 * @param {number} reconnections champ du même nom de game/gameStore.js
 * @returns {object|null} null s'il n'y a rien à dire au joueur
 */
export function errorMessage(error, version, reconnections) {
  const text = actionErrorMessage(error);
  if (!text) return null;
  return { text, version, reconnections: error instanceof ServerUnreachableError ? reconnections : null };
}

/** Texte à afficher maintenant, ou null si le message ne vaut plus. */
export function messageText(message, version, reconnections) {
  if (!message || message.version !== version) return null;
  const isRepaired = message.reconnections !== null && message.reconnections !== reconnections;
  return isRepaired ? null : message.text;
}
