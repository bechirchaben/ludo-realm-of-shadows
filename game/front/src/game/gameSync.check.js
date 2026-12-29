// Contrôle de la synchronisation avec un faux serveur en mémoire, sans
// navigateur. Lancement depuis la racine du projet :
//   node game/front/src/game/gameSync.check.js

import assert from "node:assert/strict";
import { createGameSync, nextDelay } from "./gameSync.js";
import { ApiError, ServerUnreachableError } from "../api/apiErrors.js";
import { FINISHED_POLL_INTERVAL_MS, RETRY_MAX_INTERVAL_MS } from "../config/constants.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const tick = () => new Promise((resolve) => setImmediate(resolve));
const state = (version, ...eventVersions) => ({
  changed: true, game: { version }, events: eventVersions.map((value) => ({ type: "joined", version: value })),
});

/** Synchronisation branchée sur des réponses données à la main. */
function harness() {
  const log = { updates: [], connection: [], lost: 0, left: 0, since: [], actions: [] };
  const pending = { polls: [], actions: [], starts: [], leaves: [], rematches: [] };
  const ask = (list) => new Promise((resolve, reject) => list.push({ resolve, reject }));
  const sync = createGameSync({
    fetchState: (since) => { log.since.push(since); return ask(pending.polls); },
    sendAction: (action) => { log.actions.push(action); return ask(pending.actions); },
    startGame: () => ask(pending.starts),
    leaveGame: () => ask(pending.leaves),
    rematchGame: () => ask(pending.rematches),
    onUpdate: (update) => log.updates.push([update.game.version, update.events.map((event) => event.version), update.receivedAt]),
    onConnectionChange: (connected) => log.connection.push(connected),
    onSessionLost: () => { log.lost += 1; },
    onLeft: () => { log.left += 1; },
    now: () => 500,
  });
  return { sync, log, pending };
}

await check("première demande sans version, puis événements transmis avec l'heure de réception", async () => {
  const { sync, log, pending } = harness();
  sync.start(null);
  assert.deepEqual(log.since, [null]);
  pending.polls[0].resolve(state(4, 4));
  await tick();
  assert.deepEqual(log.updates, [[4, [4], 500]]);
  sync.stop();
});

await check("jamais deux demandes d'état en même temps ; la demande pressante suit", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  sync.refresh();
  sync.refresh();
  assert.deepEqual(log.since, [4]);
  pending.polls[0].resolve({ changed: false });
  await tick();
  await new Promise((resolve) => setTimeout(resolve, 5));
  assert.deepEqual(log.since, [4, 4]);
  sync.stop();
});

await check("réponse en retard ignorée, événements déjà vus retirés", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  const sent = sync.send({ type: "roll", version: 4 });
  pending.actions[0].resolve(state(6, 5, 6));
  assert.equal(await sent, true);
  // L'interrogation partie avant l'action revient après elle.
  pending.polls[0].resolve(state(5, 5));
  await tick();
  assert.deepEqual(log.updates.map(([version]) => version), [4, 6]);
  sync.refresh();
  pending.polls[1].resolve(state(7, 5, 6, 7));
  await tick();
  assert.deepEqual(log.updates.at(-1).slice(0, 2), [7, [7]]);
  sync.stop();
});

await check("serveur revenu en arrière (version plus petite que `since`) : son état est repris", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(9));
  pending.polls[0].resolve(state(3));
  await tick();
  assert.deepEqual(log.updates.map(([version]) => version), [9, 3]);
  sync.refresh();
  assert.deepEqual(log.since, [9, 3]);
  sync.stop();
});

await check("double envoi impossible", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  const first = sync.send({ type: "roll", version: 4 });
  assert.equal(await sync.send({ type: "roll", version: 4 }), false);
  assert.equal(log.actions.length, 1);
  pending.actions[0].resolve(state(5, 5));
  await first;
  sync.stop();
});

await check("version périmée : mise à jour demandée, erreur transmise", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  pending.polls[0].resolve({ changed: false });
  await tick();
  const sent = sync.send({ type: "roll", version: 4 });
  pending.actions[0].reject(new ApiError(409, "STALE_VERSION"));
  await assert.rejects(sent, { code: "STALE_VERSION" });
  assert.deepEqual(log.since, [4, 4]);
  assert.equal(log.lost, 0);
  sync.stop();
});

/** Synchronisation au repos : première interrogation terminée. */
async function idle() {
  const tools = harness();
  tools.sync.start(state(4));
  tools.pending.polls[0].resolve({ changed: false });
  await tick();
  return tools;
}

await check("lancer la partie : un seul envoi, puis l'état est redemandé tout de suite", async () => {
  const { sync, log, pending } = await idle();
  const launched = sync.launch();
  assert.equal(await sync.launch(), false);
  assert.equal(pending.starts.length, 1);
  assert.deepEqual(log.since, [4]);
  pending.starts[0].resolve();
  assert.equal(await launched, true);
  assert.deepEqual(log.since, [4, 4]);
  sync.stop();
});

await check("lancement refusé ou coupé : erreur transmise, état redemandé, nouvel essai possible", async () => {
  for (const error of [new ApiError(409, "NOT_ENOUGH_PLAYERS"), new ApiError(409, "GAME_ALREADY_STARTED"), new ServerUnreachableError("x")]) {
    const { sync, log, pending } = await idle();
    const launched = sync.launch();
    pending.starts[0].reject(error);
    await assert.rejects(launched, error);
    assert.deepEqual([log.since, log.lost], [[4, 4], 0]);
    sync.launch();
    assert.equal(pending.starts.length, 2);
    sync.stop();
  }
});

await check("lancement avec un jeton refusé : session perdue, sans autre message", async () => {
  const { sync, log, pending } = await idle();
  const launched = sync.launch();
  pending.starts[0].reject(new ApiError(401, "UNAUTHENTICATED"));
  assert.equal(await launched, false);
  assert.deepEqual([log.lost, log.since], [1, [4]]);
});

await check("quitter : un seul envoi, même pendant une action, puis tout s'arrête", async () => {
  const { sync, log, pending } = await idle();
  const rolled = sync.send({ type: "roll", version: 4 });
  const gone = sync.leave();
  await sync.leave();
  assert.equal(pending.leaves.length, 1);
  pending.leaves[0].resolve();
  await gone;
  assert.deepEqual([log.left, log.lost], [1, 0]);
  pending.actions[0].resolve(state(5, 5));
  assert.equal(await rolled, false);
  sync.refresh();
  assert.deepEqual([log.since, log.updates.length], [[4], 1]);
});

await check("quitter : déjà parti (401), même appris par l'interrogation, n'est pas une session perdue", async () => {
  const lost = new ApiError(401, "UNAUTHENTICATED");
  const refused = await idle();
  const gone = refused.sync.leave();
  refused.pending.leaves[0].reject(lost);
  await gone;
  assert.deepEqual([refused.log.left, refused.log.lost], [1, 0]);

  const polled = await idle();
  const leaving = polled.sync.leave();
  polled.sync.refresh();
  polled.pending.polls[1].reject(lost);
  await tick();
  polled.pending.leaves[0].resolve();
  await leaving;
  assert.deepEqual([polled.log.left, polled.log.lost], [1, 0]);
});

await check("quitter : échec transmis, état redemandé, nouvel essai possible ; réponse perdue reconnue", async () => {
  const { sync, log, pending } = await idle();
  const gone = sync.leave();
  pending.leaves[0].reject(new ServerUnreachableError("x"));
  await assert.rejects(gone, ServerUnreachableError);
  assert.deepEqual([log.left, log.since], [0, [4, 4]]);
  const again = sync.leave();
  assert.equal(pending.leaves.length, 2);
  pending.leaves[1].reject(new ApiError(500, "INTERNAL_ERROR"));
  await assert.rejects(again, { code: "INTERNAL_ERROR" });
  // Le serveur avait bien reçu la demande : l'interrogation suivante le montre.
  pending.polls[1].reject(new ApiError(401, "UNAUTHENTICATED"));
  await tick();
  assert.deepEqual([log.left, log.lost], [1, 0]);
});

await check("relancer : un seul envoi, l'entrée est rendue ; refus transmis", async () => {
  const { sync, pending } = await idle();
  const entry = { token: "x", playerId: 1 };
  const asked = sync.rematch();
  assert.equal(await sync.rematch(), null);
  assert.equal(pending.rematches.length, 1);
  pending.rematches[0].resolve(entry);
  assert.equal(await asked, entry);
  const refused = sync.rematch();
  pending.rematches[1].reject(new ApiError(409, "GAME_FULL"));
  await assert.rejects(refused, { code: "GAME_FULL" });
  // Quitter pendant l'envoi attend la réponse : refusée, le départ part ensuite ;
  // acceptée, le joueur entre dans la nouvelle partie et n'y est pas oublié.
  const late = sync.rematch();
  sync.leave();
  assert.equal(pending.leaves.length, 0);
  pending.rematches[2].reject(new ApiError(409, "GAME_FULL"));
  await assert.rejects(late, { code: "GAME_FULL" });
  await tick();
  assert.equal(pending.leaves.length, 1);
  const other = await idle();
  const entered = other.sync.rematch();
  const gone = other.sync.leave();
  other.pending.rematches[0].resolve(entry);
  assert.equal(await entered, entry);
  await gone;
  assert.deepEqual([other.pending.leaves.length, other.log.left], [0, 0]);
});

await check("partie finie : le serveur est encore interrogé, moins souvent", async () => {
  const delays = [];
  const { setTimeout: original } = globalThis;
  globalThis.setTimeout = (callback, ms) => { delays.push(ms); return 0; };
  try {
    for (const status of ["playing", "finished"]) {
      const { sync, pending } = harness();
      sync.start({ changed: true, game: { version: 4, status }, events: [] });
      pending.polls[0].resolve({ changed: false });
      await tick();
      sync.stop();
    }
  } finally {
    globalThis.setTimeout = original;
  }
  assert.deepEqual(delays, [nextDelay(0), FINISHED_POLL_INTERVAL_MS]);
});

await check("réseau coupé : signalé une fois, reprise signalée une fois", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  pending.polls[0].reject(new ServerUnreachableError("x"));
  await tick();
  sync.refresh();
  pending.polls[1].reject(new ServerUnreachableError("x"));
  await tick();
  assert.deepEqual(log.connection, [false]);
  sync.refresh();
  pending.polls[2].resolve({ changed: false });
  await tick();
  assert.deepEqual(log.connection, [false, true]);
  sync.stop();
});

await check("jeton refusé : session perdue, tout s'arrête", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  pending.polls[0].reject(new ApiError(401, "UNAUTHENTICATED"));
  await tick();
  sync.refresh();
  assert.equal(log.lost, 1);
  assert.equal(log.since.length, 1);
});

await check("autre 404 (pas du jeu) : coupure signalée, session gardée, nouvel essai possible", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  pending.polls[0].reject(new ApiError(404, "HTTP_404"));
  await tick();
  assert.deepEqual([log.lost, log.connection], [0, [false]]);
  sync.refresh();
  assert.deepEqual(log.since, [4, 4]);
  sync.stop();
});

await check("après l'arrêt, une réponse tardive ne fait rien", async () => {
  const { sync, log, pending } = harness();
  sync.start(null);
  sync.stop();
  pending.polls[0].resolve(state(4));
  await tick();
  assert.deepEqual(log.updates, []);
});

await check("délais de reprise : 1 s, 2 s, 4 s, puis plafond", () => {
  assert.deepEqual([0, 1, 2, 3, 10].map(nextDelay), [1000, 2000, 4000, RETRY_MAX_INTERVAL_MS, RETRY_MAX_INTERVAL_MS]);
});

console.log(`\n${passed} vérifications réussies.`);
