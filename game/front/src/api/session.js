// Session de l'onglet : le jeton du joueur et sa partie, gardés dans
// sessionStorage. Un onglet = un joueur ; recharger la page garde la session,
// fermer l'onglet l'oublie.

import { SESSION_KEY } from "../config/constants.js";
import { isId, isObject } from "../utils/checks.js";

const isText = (value) => typeof value === "string" && value.length > 0;

/** @returns {{gameId: number, playerId: number, token: string, code: string}|null} */
export function loadSession() {
  try {
    const session = JSON.parse(sessionStorage.getItem(SESSION_KEY));
    const valid = isObject(session) && isId(session.gameId) && isId(session.playerId)
      && isText(session.token) && isText(session.code);
    return valid ? session : null;
  } catch {
    // Stockage bloqué par le navigateur ou contenu abîmé : pas de session.
    return null;
  }
}

export function saveSession(session) {
  try {
    sessionStorage.setItem(SESSION_KEY, JSON.stringify(session));
  } catch (error) {
    // La partie reste jouable, mais un rechargement ramènera à l'accueil.
    console.warn("La session n'a pas pu être gardée dans l'onglet.", error);
  }
}

export function clearSession() {
  try {
    sessionStorage.removeItem(SESSION_KEY);
  } catch {
    // Rien n'a pu être gardé : rien à effacer.
  }
}
