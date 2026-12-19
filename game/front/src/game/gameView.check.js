// Contrôle du déroulé d'une partie, sans navigateur : on regarde ce que la vue
// écrit dans le store, ce qu'elle annonce, et dans quel ordre.
//   node game/front/src/game/gameView.check.js

import assert from "node:assert/strict";
import {
  JOURNAL_LENGTH, PAWN_CAPTURE_MS, PAWN_POWER_MS, PAWN_STEP_MS, TRAP_FALL_MS, TRAP_FLASH_MS, TRAP_SHAKE_MS,
} from "../config/constants.js";
import { wait } from "../utils/wait.js";
import { animationDuration } from "./eventPlayer.js";
import { createGameStore } from "./gameStore.js";
import { createGameView } from "./gameView.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const player = (id, seat, camp, name) => ({
  id, seat, camp, name, rank: null, left: false,
  pawns: ["horse", "knight", "mage", "thief"].map((character, pawn) => ({ pawn, character, progress: null })),
});
const alice = player(1, 1, "red", "Alice");
const bob = player(2, 3, "green", "Bob");
const waiting = (version, ...players) => ({
  version, status: "waiting", you: 1, hostId: 1, rematch: false, players, turn: null, lastRoll: null,
});
const playing = (version, lastRoll = null) => ({
  ...waiting(version, alice, bob), status: "playing", lastRoll,
  turn: {
    playerId: 2, step: "roll", face: null, moves: [], powerUsed: false, powers: [], cardPlayed: false, cards: [],
    remainingMs: 60000, durationMs: 60000,
  },
});
const update = (game, ...events) => ({ game, events, receivedAt: 120 });

/** Signal déjà coupé : les attentes passent tout de suite. */
const skipped = AbortSignal.abort();
const tick = () => new Promise((resolve) => setImmediate(resolve));

function harness({ takesFocus = false, news } = {}) {
  const store = createGameStore();
  const log = [];
  const view = createGameView({
    store,
    controls: { pause: () => log.push("pause"), resume: ({ version }) => log.push(`reprise ${version}`) },
    announce: (text) => log.push(text),
    setTitle: (title) => log.push(`titre ${title}`),
    canAnimate: () => true,
    takesFocus,
    news,
  });
  return { view, store, log, state: () => store.getState() };
}

await check("état affiché : partie, moment, dé, titre, annonce, puis commandes", () => {
  const { view, log, state } = harness();
  const game = playing(3, { playerId: 1, face: 5 });
  view.begin();
  view.settle(update(game), true);
  assert.equal(state().game, game);
  assert.equal(state().receivedAt, 120);
  assert.deepEqual(state().dice, { face: 5, isRolling: false });
  assert.deepEqual(log, ["pause", "titre Au tour de Bob", "Au tour de Bob.", "reprise 3"]);
});

await check("d'autres états attendent : les commandes ne reprennent pas", () => {
  const { view, log } = harness();
  view.settle(update(playing(3)), false);
  assert.ok(!log.includes("reprise 3"));
});

await check("focus demandé une seule fois, en venant de l'accueil seulement", () => {
  const entering = harness({ takesFocus: true });
  entering.view.settle(update(waiting(1, alice)), true);
  const request = entering.state().focus;
  assert.equal(request.on, "waiting");
  entering.view.settle(update(waiting(2, alice, bob)), true);
  assert.equal(entering.state().focus, request);
  const reloaded = harness();
  reloaded.view.settle(update(playing(3)), true);
  assert.equal(reloaded.state().focus, null);
});

await check("journal : le plus récent d'abord, longueur limitée, une key par ligne", () => {
  const { view, state } = harness();
  const roll = { type: "rolled", playerId: 1, extraRoll: false, turnCancelled: false, noMovePossible: false };
  for (let face = 1; face <= 6; face++) view.report({ ...roll, face }, update(playing(3)));
  view.report({ type: "timedOut", playerId: 2 }, update(playing(4)));
  const { journal, highlight } = state();
  assert.equal(journal.length, JOURNAL_LENGTH);
  assert.deepEqual(journal.slice(0, 2).map(({ text }) => text), ["Temps écoulé pour Bob.", "Vous avez fait 6."]);
  assert.equal(new Set(journal.map(({ id }) => id)).size, JOURNAL_LENGTH);
  assert.equal(highlight, "Temps écoulé pour Bob.");
});

await check("événements racontés puis annoncés en une fois, avec le tour", () => {
  const { view, log, state } = harness();
  const game = playing(3);
  view.report({ type: "started", playerId: 1 }, update(game));
  view.report({ type: "rematch", playerId: 2 }, update(game));
  assert.equal(state().rematchNews, "Bob relance une partie.");
  view.settle(update(game), true);
  assert.equal(log[1], "La partie commence à 2 joueurs. Bob relance une partie. Au tour de Bob.");
});

await check("relance après une capture : dans le journal, et annoncée une seule fois", () => {
  const { view, log, state } = harness();
  const choosing = playing(3);
  choosing.turn = { ...choosing.turn, step: "move", face: 2 };
  view.settle(update(choosing), true);
  log.length = 0;
  const capture = {
    type: "moved", playerId: 2, pawn: 2, from: 3, to: 5, bounced: false, trot: false,
    captured: [{ playerId: 1, pawn: 0 }], resisted: [], arrived: false, extraRoll: true,
  };
  view.report(capture, update(playing(4)));
  view.settle(update(playing(4)), true);
  const sentence = "Le Mage de Bob avance de 2 cases. Capture : votre Cheval, retour à l'écurie. Bob relance.";
  assert.equal(state().journal[0].text, sentence);
  assert.deepEqual(log, ["titre Au tour de Bob", sentence, "reprise 4"]);
});

await check("fait marquant : la capture sans la relance, qui ne vaut plus au tour suivant", () => {
  const { view, state } = harness();
  view.report({
    type: "moved", playerId: 1, pawn: 2, from: 3, to: 5, bounced: false, trot: false,
    captured: [{ playerId: 2, pawn: 0 }], resisted: [], arrived: false, extraRoll: true,
  }, update(playing(4)));
  const fact = "Votre Mage avance de 2 cases. Capture : le Cheval de Bob, retour à l'écurie.";
  assert.equal(state().highlight, fact);
  assert.equal(state().journal[0].text, `${fact} Vous relancez le dé.`);
});

await check("lancer : le dé roule, puis montre la face du serveur", async () => {
  const { view, store, state } = harness();
  const seen = [];
  store.subscribe(({ dice }) => seen.push(dice));
  await view.animate({ type: "rolled", face: 4, playerId: 1 }, update(playing(3)), skipped);
  assert.deepEqual(seen, [{ face: 0, isRolling: true }, { face: 4, isRolling: false }]);
  assert.equal(state().game, null, "l'état vient seulement à la fin");
});

await check("déplacement : un glissement par case, puis le retour du capturé", async () => {
  const { view, store } = harness();
  const seen = [];
  store.subscribe(({ slides }) => seen.push(slides));
  const event = {
    type: "moved", playerId: 1, pawn: 2, from: 3, to: 5, bounced: false, captured: [{ playerId: 2, pawn: 0 }],
  };
  await view.animate(event, update(playing(3)), new AbortController().signal);
  const step = { campId: "red", pawn: 2, ms: PAWN_STEP_MS };
  assert.deepEqual(seen, [
    [{ ...step, progress: 4 }],
    [{ ...step, progress: 5 }],
    [{ campId: "green", pawn: 0, progress: null, ms: PAWN_CAPTURE_MS }],
  ]);
});

await check("pouvoir : la cible (et le Mage d'un échange) glisse d'un geste, puis les captures", async () => {
  const { view, store } = harness();
  const seen = [];
  store.subscribe(({ slides }) => seen.push(slides));
  const bash = {
    type: "powerUsed", playerId: 1, power: "shieldBash", pawn: 1, target: { playerId: 2, pawn: 2 },
    from: 13, to: 13, targetFrom: 40, targetTo: 37, captured: [{ playerId: 1, pawn: 3 }], resisted: [],
  };
  const swap = { ...bash, power: "swap", pawn: 2, from: 20, to: 24, captured: [] };
  await view.animate(bash, update(playing(3)), new AbortController().signal);
  await view.animate(swap, update(playing(3)), new AbortController().signal);
  assert.deepEqual(seen, [
    [{ campId: "green", pawn: 2, progress: 37, ms: PAWN_POWER_MS }],
    [{ campId: "red", pawn: 3, progress: null, ms: PAWN_CAPTURE_MS }],
    [{ campId: "green", pawn: 2, progress: 37, ms: PAWN_POWER_MS }, { campId: "red", pawn: 2, progress: 24, ms: PAWN_POWER_MS }],
  ]);
  assert.equal(animationDuration([bash, swap]), 2 * PAWN_POWER_MS + PAWN_CAPTURE_MS);
});

await check("Poussée de force : la cible glisse, puis les captures ; vol et autres cartes : rien ne bouge", async () => {
  const { view, store } = harness();
  const seen = [];
  store.subscribe(({ slides }) => seen.push(slides));
  const push = {
    type: "cardPlayed", playerId: 1, card: "forcePush", target: { playerId: 2, pawn: 0 },
    targetFrom: 12, targetTo: 10, captured: [{ playerId: 1, pawn: 1 }], resisted: [],
  };
  const steal = {
    type: "powerUsed", playerId: 1, power: "steal", pawn: 3, target: { playerId: 2, pawn: 0 },
    from: 8, to: 8, targetFrom: 12, targetTo: 12, captured: [], resisted: [], stolen: null,
  };
  const sprint = { type: "cardPlayed", playerId: 1, card: "doubleSprint" };
  for (const event of [push, steal, sprint]) await view.animate(event, update(playing(3)), new AbortController().signal);
  assert.deepEqual(seen, [
    [{ campId: "green", pawn: 0, progress: 10, ms: PAWN_POWER_MS }],
    [{ campId: "red", pawn: 1, progress: null, ms: PAWN_CAPTURE_MS }],
  ]);
  assert.equal(animationDuration([push, steal, sprint]), PAWN_POWER_MS + PAWN_CAPTURE_MS);
});

await check("déplacement interrompu, ou joueur inconnu : rien ne glisse", async () => {
  const { view, state } = harness();
  const event = { type: "moved", playerId: 1, pawn: 2, from: 3, to: 5, bounced: false, captured: [] };
  await view.animate(event, update(playing(3)), skipped);
  await view.animate({ ...event, playerId: 9 }, update(playing(3)), new AbortController().signal);
  assert.deepEqual(state().slides, []);
});

await check("piège : la Fosse fait tomber le héros, la Case à pics le fait trembler puis reculer", async () => {
  const { view, store } = harness();
  const seen = [];
  store.subscribe(({ trapHit, slides }) => seen.push({ trapHit, slides }));
  const pit = {
    type: "trapTriggered", playerId: 2, ownerId: 1, card: "pitTrap", square: 30, pawn: 1, from: 2, to: 2, turnLost: true,
  };
  const spikes = { ...pit, card: "spikeTrap", to: 0, turnLost: false };
  const game = playing(3);
  await view.animate(pit, update(game), new AbortController().signal);
  await view.animate(spikes, update(game), new AbortController().signal);
  const hit = { campId: "green", pawn: 1, place: "circuit-30" };
  assert.deepEqual(seen.map(({ trapHit }) => trapHit), [
    { ...hit, motion: "fall", ms: TRAP_FALL_MS }, { ...hit, motion: "shake", ms: TRAP_SHAKE_MS },
    { ...hit, motion: "shake", ms: TRAP_SHAKE_MS },
  ]);
  assert.deepEqual(seen.at(-1).slides, [{ campId: "green", pawn: 1, progress: 0, ms: PAWN_POWER_MS }]);
  // Raconté juste après son animation : pas de clignotement en plus.
  const shown = store.getState().trapHit;
  view.report(spikes, update(game));
  assert.equal(store.getState().trapHit, shown);
  assert.equal(animationDuration([pit, spikes]), TRAP_FALL_MS + TRAP_SHAKE_MS + PAWN_POWER_MS);
});

await check("piège sans animation (réduite, coupée) : la case clignote, rien ne bouge", async () => {
  const { view, state } = harness();
  const pit = {
    type: "trapTriggered", playerId: 1, ownerId: 2, card: "pitTrap", square: 5, pawn: 0, from: 5, to: 5, turnLost: true,
  };
  await view.animate(pit, update(playing(3)), skipped);
  assert.equal(state().trapHit, null, "coupée avant de commencer");
  view.report(pit, update(playing(3)));
  await tick(); // piège sur moi : après la fenêtre, ici déjà fermée
  assert.deepEqual(state().trapHit, { campId: "red", pawn: 0, place: "circuit-5", motion: "flash", ms: TRAP_FLASH_MS });
  assert.deepEqual(state().slides, []);
  view.report({ ...pit, playerId: 9 }, update(playing(3)));
  assert.equal(state().trapHit.place, "circuit-5", "victime inconnue : rien");
});

const trapOn = (playerId) => ({
  type: "trapTriggered", playerId, ownerId: 3 - playerId, card: "pitTrap", square: 5, pawn: 0, from: 5, to: 5, turnLost: true,
});
await check("piège coupé pendant la fenêtre : la case clignote ; coupé pendant la chute : rien de plus", async () => {
  // La fenêtre de la victime attend « J'ai compris » : seule une coupure la fait passer.
  const waiting = { report() {}, settle() {}, readTrap: (event, game, signal) => wait(60000, signal) };
  const { view, state } = harness({ news: waiting });
  const event = trapOn(2);
  const reading = new AbortController();
  const animation = view.animate(event, update(playing(3)), reading.signal);
  reading.abort();
  await animation;
  assert.equal(state().trapHit, null, "aucune chute après une coupure");
  view.report(event, update(playing(3)));
  assert.equal(state().trapHit.motion, "flash");

  const falling = harness();
  const cut = new AbortController();
  const fall = falling.view.animate(event, update(playing(3)), cut.signal);
  await tick(); // la fenêtre (absente ici) est passée : la chute commence
  assert.equal(falling.state().trapHit.motion, "fall");
  const shown = falling.state().trapHit;
  cut.abort();
  await fall;
  falling.view.report(event, update(playing(3)));
  assert.equal(falling.state().trapHit, shown, "pas de clignotement en plus");
});

await check("piège sur moi sans animation : la case clignote seulement après la fermeture de la fenêtre", async () => {
  const { view, store, state } = harness();
  const flashes = [];
  store.subscribe(({ trapHit }) => { if (trapHit && !flashes.includes(trapHit)) flashes.push(trapHit); });
  const first = trapOn(1);
  const second = { ...first, version: 4, square: 9 };
  // cards/cardNews.js ouvre la fenêtre en racontant le piège.
  store.setState({ attackNews: { attacks: [first], now: true } });
  view.report(first, update(playing(3)));
  view.report(second, update(playing(3)));
  await tick();
  assert.equal(state().trapHit, null, "fenêtre ouverte : rien ne clignote derrière");
  store.setState({ attackNews: null });
  await tick();
  assert.deepEqual(flashes.map(({ place, motion }) => `${motion}@${place}`), ["flash@circuit-9"],
    "un seul clignotement, le plus récent");
  // Fin de partie avec une fenêtre ouverte : plus rien n'attend.
  store.setState({ attackNews: { attacks: [first], now: true } });
  view.report(first, update(playing(3)));
  view.dispose();
  store.setState({ attackNews: null });
  await tick();
  assert.equal(flashes.length, 1);
});

console.log(`\n${passed} vérifications réussies.`);
