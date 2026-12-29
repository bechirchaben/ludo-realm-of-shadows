// Demandes à l'API du jeu (docs/api.md), envoyées par le client HTTP du framework.
// Tout échec devient une ApiError (refus du serveur) ou une ServerUnreachableError (aucune
// réponse exploitable). Les réponses sont vérifiées avant d'être rendues
// (api/responses.js). Vérifié par apiClient.check.js.

import { HttpClient, ResponseError } from "../../../../framework-js/src/framework.js";
import { API_ROOT, REQUEST_TIMEOUT_MS } from "../config/constants.js";
import { ServerUnreachableError, toApiError } from "./apiErrors.js";
import { readEntry, readState } from "./responses.js";

const http = new HttpClient({
  baseUrl: API_ROOT,
  timeout: REQUEST_TIMEOUT_MS,
  retries: 0, // game/gameSync.js redemande déjà l'état, à son rythme
  fetchOptions: { cache: "no-store" },
});

const isSuccess = (status) => status >= 200 && status < 300;

/** @returns {Promise<unknown>} contenu de la réponse, ou null si elle est vide (204) */
async function request(method, path, { token, body, signal } = {}) {
  const headers = token ? { Authorization: `Bearer ${token}` } : {};
  try {
    return await http.request(method, path, { headers, body, signal });
  } catch (error) {
    // Réseau coupé, délai dépassé ou demande annulée.
    if (!(error instanceof ResponseError)) throw new ServerUnreachableError("Le serveur n'a pas répondu.", error);
    // Le framework signale ainsi un JSON illisible, même si le serveur a dit oui.
    if (isSuccess(error.status)) throw new ServerUnreachableError("Réponse du serveur hors contrat.", error);
    throw toApiError(error.status, error.body);
  }
}

/** Vérifie la forme d'une réponse ; hors contrat, c'est une réponse illisible. */
function checked(read, content) {
  try {
    return read(content);
  } catch (error) {
    throw new ServerUnreachableError("Réponse du serveur hors contrat.", error);
  }
}

export async function createGame(name, signal) {
  return checked(readEntry, await request("POST", "/games", { body: { name }, signal }));
}

export async function joinGame(code, name, signal) {
  return checked(readEntry, await request("POST", "/games/join", { body: { code, name }, signal }));
}

/** @param {number|null} since version connue, ou null pour l'état complet */
export async function fetchState({ gameId, token }, since, signal) {
  const query = since === null ? "" : `?since=${since}`;
  const path = `/games/${gameId}/state${query}`;
  return checked(readState, await request("GET", path, { token, signal }));
}

/** Lance la partie (hôte seulement). Réponse 204, sans corps : rien à lire. */
export async function startGame({ gameId, token }, signal) {
  await request("POST", `/games/${gameId}/start`, { token, signal });
}

/** Quitte la partie. Réponse 204, sans corps : le jeton ne vaut plus rien ensuite. */
export async function leaveGame({ gameId, token }, signal) {
  await request("POST", `/games/${gameId}/leave`, { token, signal });
}

/** Relance une partie finie. Réponse : l'entrée dans la nouvelle salle d'attente. */
export async function rematchGame({ gameId, token }, signal) {
  return checked(readEntry, await request("POST", `/games/${gameId}/rematch`, { token, signal }));
}

/**
 * @param {{type: "roll"|"move"|"power"|"card"|"stealChoice", version: number}} action
 *   avec les champs propres à chaque type (docs/api.md, « Actions »)
 */
export async function sendAction({ gameId, token }, action, signal) {
  const path = `/games/${gameId}/actions`;
  return checked(readState, await request("POST", path, { token, body: action, signal }));
}
