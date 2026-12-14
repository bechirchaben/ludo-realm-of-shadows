// Petit client HTTP de l'API du jeu (docs/api.md) : envoie du JSON, joint le
// jeton, limite l'attente et transforme tout échec en ApiError ou NetworkError.
// Les réponses sont vérifiées avant d'être rendues (api/responses.js).

import { API_ROOT, REQUEST_TIMEOUT_MS } from "../config/constants.js";
import { NetworkError, toApiError } from "./apiErrors.js";
import { readEntry, readState } from "./responses.js";

async function request(method, path, { token, body, signal } = {}) {
  const headers = { Accept: "application/json" };
  if (token) headers.Authorization = `Bearer ${token}`;
  if (body) headers["Content-Type"] = "application/json";
  const timeout = AbortSignal.timeout(REQUEST_TIMEOUT_MS);

  let response;
  let text;
  try {
    response = await fetch(`${API_ROOT}${path}`, {
      method,
      headers,
      body: body ? JSON.stringify(body) : undefined,
      cache: "no-store",
      signal: signal ? AbortSignal.any([signal, timeout]) : timeout,
    });
    text = await response.text();
  } catch (error) {
    throw new NetworkError("Le serveur n'a pas répondu.", error);
  }

  let content = null;
  try {
    content = JSON.parse(text);
  } catch {
    // Pas du JSON (page d'erreur du serveur web, par exemple) : traité dessous.
  }
  if (!response.ok) throw toApiError(response.status, content);
  return content;
}

/** Vérifie la forme d'une réponse ; hors contrat, c'est une réponse illisible. */
function checked(read, content) {
  try {
    return read(content);
  } catch (error) {
    throw new NetworkError("Réponse du serveur hors contrat.", error);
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

/** @param {{type: "roll"|"move", version: number, pawn?: number}} action */
export async function sendAction({ gameId, token }, action, signal) {
  const path = `/games/${gameId}/actions`;
  return checked(readState, await request("POST", path, { token, body: action, signal }));
}
