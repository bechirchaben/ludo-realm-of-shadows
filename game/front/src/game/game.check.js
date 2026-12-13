// Contrôle de la synchronisation et de la file d'événements avec un faux
// serveur en mémoire, sans navigateur. Lancement depuis la racine du projet :
//   node game/front/src/game/game.check.js

import assert from "node:assert/strict";
import { createGameSync, nextDelay } from "./gameSync.js";
import { animationDuration, createEventPlayer } from "./eventPlayer.js";
import { ApiError, NetworkError } from "../api/apiErrors.js";
import { DICE_ROLL_ANIMATION_MS, PAWN_CAPTURE_MS, PAWN_STEP_MS, RETRY_MAX_INTERVAL_MS } from "../config/constants.js";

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
  const log = { updates: [], connection: [], lost: 0, since: [], actions: [] };
  const pending = { polls: [], actions: [], starts: [] };
  const ask = (list) => new Promise((resolve, reject) => list.push({ resolve, reject }));
  const sync = createGameSync({
    fetchState: (since) => { log.since.push(since); return ask(pending.polls); },
    sendAction: (action) => { log.actions.push(action); return ask(pending.actions); },
    startGame: () => ask(pending.starts),
    onUpdate: (update) => log.updates.push([update.game.version, update.events.map((event) => event.version), update.receivedAt]),
    onConnectionChange: (connected) => log.connection.push(connected),
    onSessionLost: () => { log.lost += 1; },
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
  for (const error of [new ApiError(409, "NOT_ENOUGH_PLAYERS"), new ApiError(409, "GAME_ALREADY_STARTED"), new NetworkError("x")]) {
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

await check("réseau coupé : signalé une fois, reprise signalée une fois", async () => {
  const { sync, log, pending } = harness();
  sync.start(state(4));
  pending.polls[0].reject(new NetworkError("x"));
  await tick();
  sync.refresh();
  pending.polls[1].reject(new NetworkError("x"));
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

const move = (from, to, captured = [], bounced = false) => ({ type: "moved", from, to, bounced, captured });

await check("durée d'animation : dé, une durée par case, retour d'un capturé", () => {
  assert.equal(animationDuration([{ type: "rolled" }]), DICE_ROLL_ANIMATION_MS);
  assert.equal(animationDuration([move(3, 7)]), 4 * PAWN_STEP_MS);
  assert.equal(animationDuration([move(null, 0), move(3, 5, [{}])]), 3 * PAWN_STEP_MS + PAWN_CAPTURE_MS);
  // Recul : toutes les cases comptent, même s'il revient d'où il vient.
  assert.equal(animationDuration([move(51, 51, [], true)]), 6 * PAWN_STEP_MS);
  assert.equal(animationDuration([move(51, 52, [], true)]), 5 * PAWN_STEP_MS);
  assert.equal(animationDuration([move(54, 49, [], true)]), 5 * PAWN_STEP_MS);
  assert.equal(animationDuration([{ type: "joined" }]), 0);
});

/** File d'événements dont chaque animation se termine au tour suivant. */
function recorder({ canAnimate = true } = {}) {
  const log = [];
  const player = createEventPlayer({
    canAnimate: () => canAnimate,
    begin: () => log.push("début"),
    animate: async (event) => { log.push(`anime ${event.id}`); await tick(); },
    report: (event) => log.push(`dit ${event.id}`),
    settle: (update, isLatest) => log.push(`état ${update.game.version}${isLatest ? " final" : ""}`),
  });
  return { log, player };
}
const update = (version, ...ids) => ({ game: { version }, events: ids.map((id) => ({ type: "rolled", id })) });

await check("file jouée dans l'ordre, l'état après ses événements", async () => {
  const { log, player } = recorder();
  player.push(update(1, "a", "b"));
  player.push(update(2, "c"));
  for (let i = 0; i < 8; i++) await tick();
  assert.deepEqual(log, ["début", "anime a", "dit a", "anime b", "dit b", "état 1",
    "début", "anime c", "dit c", "état 2 final"]);
});

await check("animations réduites ou file trop longue : événements racontés, état direct", async () => {
  const reduced = recorder({ canAnimate: false });
  reduced.player.push(update(1, "a"));
  assert.deepEqual(reduced.log, ["début", "dit a", "état 1 final"]);
  const late = recorder();
  late.player.push(update(1, ...Array(20).fill("x")));
  await tick();
  assert.ok(!late.log.includes("anime x"));
  assert.equal(late.log.at(-1), "état 1 final");
});

await check("onglet caché pendant une animation : la suite n'est plus animée", async () => {
  const { log, player } = recorder();
  player.push(update(1, "a", "b"));
  player.skip();
  await tick();
  await tick();
  assert.deepEqual(log, ["début", "anime a", "dit a", "dit b", "état 1 final"]);
});

console.log(`\n${passed} vérifications réussies.`);
