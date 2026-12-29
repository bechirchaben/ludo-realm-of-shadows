// Contrôle des demandes à l'API, sans navigateur ni serveur : fetch est remplacé
// par une fausse fonction qui donne la réponse voulue. Lancement depuis la racine
// du projet :
//   node game/front/src/api/apiClient.check.js

import assert from "node:assert/strict";
import { REQUEST_TIMEOUT_MS } from "../config/constants.js";
import { createGame, fetchState, joinGame, leaveGame, rematchGame, sendAction, startGame } from "./apiClient.js";
import { ApiError, ServerUnreachableError } from "./apiErrors.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

// --- Faux serveur -----------------------------------------------------------

let requests = []; // demandes reçues depuis le dernier appel à serve()
let answer = null;

globalThis.fetch = async (url, options) => {
  requests.push({ url, ...options });
  return answer(options);
};

/** Prépare la réponse du faux serveur et oublie les demandes précédentes. */
function serve(makeAnswer) {
  answer = makeAnswer;
  requests = [];
}

const reply = (status, text, type = "application/json; charset=utf-8") =>
  () => new Response(text, { status, headers: { "Content-Type": type } });
const replyJson = (status, body) => reply(status, JSON.stringify(body));

/** Serveur muet : comme le vrai fetch, échoue seulement quand le signal est coupé. */
const silence = ({ signal }) => new Promise((resolve, reject) => {
  if (signal.aborted) reject(signal.reason);
  signal.addEventListener("abort", () => reject(signal.reason));
});

const pawns = ["horse", "knight", "mage", "thief"]
  .map((character, pawn) => ({ pawn, character, progress: null, shielded: false, hidden: false, cooldown: 0 }));
const game = {
  id: 12, code: "K7M2QX", status: "waiting", version: 1, you: 3, hostId: 3, rematch: false,
  players: [{ id: 3, seat: 1, camp: "red", name: "Alice", rank: null, left: false, handCount: 0, cursed: false, skipNext: false, pawns }],
  turn: null, lastRoll: null, hand: [], traps: [], deck: null, clock: null,
};
const entry = { token: "abc", playerId: 3, game, events: [] };
const state = { changed: true, game, events: [] };
const session = { gameId: 12, token: "abc" };

// --- Contrôles --------------------------------------------------------------

/** La demande échoue avec une ServerUnreachableError, envoyée une seule fois. */
async function assertServerUnreachableError(promise, message) {
  await assert.rejects(promise, (error) => {
    assert.ok(error instanceof ServerUnreachableError, `reçu : ${error}`);
    assert.equal(error.message, message);
    assert.ok(error.cause, "la cause est gardée pour la console");
    return true;
  });
  assert.equal(requests.length, 1, "aucun nouvel essai");
}

const NO_ANSWER = "Le serveur n'a pas répondu.";
const UNREADABLE = "Réponse du serveur hors contrat.";

await check("adresse, méthode et corps de chaque demande", async () => {
  const cases = [
    [() => createGame("Alice"), entry, "POST", "/api/games", { name: "Alice" }],
    [() => joinGame("K7M2QX", "Bob"), entry, "POST", "/api/games/join", { code: "K7M2QX", name: "Bob" }],
    [() => fetchState(session, null), state, "GET", "/api/games/12/state", undefined],
    [() => fetchState(session, 41), state, "GET", "/api/games/12/state?since=41", undefined],
    [() => rematchGame(session), entry, "POST", "/api/games/12/rematch", undefined],
    [() => sendAction(session, { type: "roll", version: 4 }), state, "POST", "/api/games/12/actions", { type: "roll", version: 4 }],
  ];
  for (const [send, body, method, url, sent] of cases) {
    serve(replyJson(200, body));
    assert.deepEqual(await send(), body);
    const [request] = requests;
    assert.deepEqual([request.method, request.url, request.cache], [method, url, "no-store"]);
    assert.equal(request.body, sent && JSON.stringify(sent));
    assert.equal(request.headers["Content-Type"], sent && "application/json");
  }
});

await check("jeton dans l'en-tête Authorization, absent sans session", async () => {
  serve(replyJson(200, state));
  await fetchState(session, null);
  assert.equal(requests[0].headers.Authorization, "Bearer abc");
  serve(replyJson(201, entry));
  await createGame("Alice");
  assert.equal("Authorization" in requests[0].headers, false);
});

await check("204 sans corps : lancer et quitter réussissent", async () => {
  for (const send of [startGame, leaveGame]) {
    serve(() => new Response(null, { status: 204 }));
    assert.equal(await send(session), undefined);
    assert.equal(requests[0].body, undefined);
  }
});

await check("refus : ApiError avec le statut, le code et les détails", async () => {
  serve(replyJson(422, { error: { code: "INVALID_REQUEST", message: "x", details: { fields: ["name"] } } }));
  await assert.rejects(createGame("?"), (error) => {
    assert.ok(error instanceof ApiError);
    assert.deepEqual([error.status, error.code, error.details], [422, "INVALID_REQUEST", { fields: ["name"] }]);
    return true;
  });
  serve(replyJson(401, { error: { code: "UNAUTHENTICATED", message: "x", details: {} } }));
  await assert.rejects(fetchState(session, 1), (error) => error instanceof ApiError && error.isSessionLost);
});

await check("erreur sans le format de l'API : ApiError HTTP_…, la session est gardée", async () => {
  const answers = [
    reply(404, "<h1>404</h1>", "text/html"),
    reply(503, "", "text/html"),
    reply(500, "{ coupé"),
    replyJson(502, ["inattendu"]),
  ];
  for (const makeAnswer of answers) {
    serve(makeAnswer);
    const { status } = makeAnswer();
    await assert.rejects(fetchState(session, 1), (error) =>
      error instanceof ApiError && error.code === `HTTP_${status}` && !error.isSessionLost);
    assert.equal(requests.length, 1, "aucun nouvel essai, même pour un GET");
  }
});

await check("réponse 200 inutilisable : ServerUnreachableError", async () => {
  const answers = [
    reply(200, "{ coupé"),
    reply(200, ""),
    reply(200, "<p>Bienvenue</p>", "text/html"),
    replyJson(200, { ...state, game: { ...game, status: "inconnu" } }),
  ];
  for (const makeAnswer of answers) {
    serve(makeAnswer);
    await assertServerUnreachableError(fetchState(session, 1), UNREADABLE);
  }
});

await check("réseau coupé : ServerUnreachableError, sans nouvel essai", async () => {
  serve(() => Promise.reject(new TypeError("Failed to fetch")));
  await assertServerUnreachableError(fetchState(session, 1), NO_ANSWER);
  serve(() => Promise.reject(new TypeError("Failed to fetch")));
  await assertServerUnreachableError(createGame("Alice"), NO_ANSWER);
});

await check("délai dépassé : ServerUnreachableError", async () => {
  const realTimeout = AbortSignal.timeout;
  const delays = [];
  // Le délai demandé est noté, mais il passe tout de suite.
  AbortSignal.timeout = (delay) => {
    delays.push(delay);
    const controller = new AbortController();
    setTimeout(() => controller.abort(new DOMException("Trop long.", "TimeoutError")), 1);
    return controller.signal;
  };
  try {
    serve(silence);
    await assertServerUnreachableError(fetchState(session, 1), NO_ANSWER);
    assert.deepEqual(delays, [REQUEST_TIMEOUT_MS]);
  } finally {
    AbortSignal.timeout = realTimeout;
  }
});

await check("annulation par l'écran : ServerUnreachableError, avant ou pendant l'envoi", async () => {
  const controller = new AbortController();
  serve(silence);
  const pending = createGame("Alice", controller.signal);
  controller.abort();
  await assertServerUnreachableError(pending, NO_ANSWER);
  serve(silence);
  await assertServerUnreachableError(createGame("Alice", controller.signal), NO_ANSWER);
});

console.log(`\n${passed} vérifications réussies.`);
