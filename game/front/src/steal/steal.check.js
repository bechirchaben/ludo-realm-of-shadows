// Contrôle de la recharge des pouvoirs et du Vol à la main pleine (docs/api.md, règles 38
// et 39), sans navigateur ni serveur : lecture de `cooldown`, de `turn.stealChoice` et de
// `stealResolved`, phrases du journal et des tuiles, dé bloqué, envoi de `stealChoice`.
//   node game/front/src/steal/steal.check.js

import assert from "node:assert/strict";
import { readEvents, readGame } from "../api/responses.js";
import { describeEvent } from "../game/gameMessages.js";
import { canRoll } from "../game/gameState.js";
import { createGameStore } from "../game/gameStore.js";
import { createTurnControls } from "../game/turnControls.js";
import { cooldownLabel, cooldownNotes, cooldownText, readCooldown } from "../powers/cooldown.js";
import { keepLabel, pendingSteal, STEAL_WAIT_REASON } from "./stealMessages.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const pawns = (progress, cooldowns = [0, 0, 0, 0]) => progress.map((value, pawn) => ({
  pawn, character: IDS[pawn], progress: value, shielded: false, hidden: false, cooldown: cooldowns[pawn],
}));
const player = (id, seat, camp, name, list, handCount) => ({
  id, seat, camp, name, rank: null, left: false, handCount, cursed: false, skipNext: false, pawns: list,
});
const turn = (playerId, extra = {}) => ({
  playerId, step: "roll", face: null, sixesInARow: 0, moves: [], powerUsed: true, powers: [], cardPlayed: false,
  cards: [], loadedFace: null, bonus: false, sprintPending: false, remainingMs: 50000, durationMs: 60000, ...extra,
});
const HAND = ["forcePush", "doubleSprint", "pitTrap", "cursedRoll"];
// Alice (1) vient de voler Bob (2) avec sa main pleine : le choix attend. Son Voleur recharge.
const raw = (you, extra = {}) => ({
  id: 1, code: "ABCDEF", status: "playing", version: 40, you, hostId: 1, rematch: false,
  players: [
    player(1, 1, "red", "Alice", pawns([5, 20, 0, 12], [0, 0, 0, 3]), 4),
    player(2, 3, "green", "Bob", pawns([30, null, 2, 60], [0, 2, 1, 0]), 2),
  ],
  turn: turn(1, { stealChoice: { card: you === 1 ? "loadedDice" : null } }),
  lastRoll: null, hand: you === 1 ? HAND : ["spikeTrap", "loadedDice"], traps: [], deck: { remaining: 5, discarded: 0 },
  clock: { phase: "day", round: 3, roundsLeft: 2 },
  ...extra,
});
const alice = readGame(raw(1));
const bob = readGame(raw(2));
const resolved = (fields) => readEvents([{ type: "stealResolved", version: 41, playerId: 1, ...fields }])[0];

await check("lecture de la recharge : nombre reçu, 0 si absent, refus si invalide", () => {
  assert.deepEqual(alice.players[0].pawns.map(({ cooldown }) => cooldown), [0, 0, 0, 3]);
  assert.deepEqual(bob.players[1].pawns.map(({ cooldown }) => cooldown), [0, 2, 1, 0]);
  assert.equal(readCooldown(undefined), 0);
  for (const wrong of [-1, 4, 1.5, "2", null]) assert.throws(() => readCooldown(wrong), /recharge/);
  const old = raw(1, { turn: turn(1) });
  old.players.forEach(({ pawns: list }) => list.forEach((pawn) => { delete pawn.cooldown; }));
  assert.deepEqual(readGame(old).players[0].pawns.map(({ cooldown }) => cooldown), [0, 0, 0, 0]);
});

await check("lecture du choix du Vol : carte pour le Voleur, null pour les autres, absent toléré", () => {
  assert.deepEqual(alice.turn.stealChoice, { card: "loadedDice" });
  assert.deepEqual(bob.turn.stealChoice, { card: null });
  assert.equal(readGame(raw(1, { turn: turn(1) })).turn.stealChoice, null);
  assert.equal(readGame(raw(1, { turn: turn(1, { stealChoice: null }) })).turn.stealChoice, null);
  // Carte cachée au Voleur, carte montrée aux autres, choix hors de l'étape du dé : refusés.
  assert.throws(() => readGame(raw(1, { turn: turn(1, { stealChoice: { card: null } }) })), /choix du Vol/);
  assert.throws(() => readGame(raw(2, { turn: turn(1, { stealChoice: { card: "loadedDice" } }) })), /choix du Vol/);
  assert.throws(() => readGame(raw(1, { turn: turn(1, { step: "move", face: 3, stealChoice: { card: "loadedDice" } }) })),
    /choix du Vol/);
});

await check("dé bloqué pendant le choix ; seul le Voleur a une carte à choisir", () => {
  assert.equal(canRoll(alice), false);
  assert.equal(canRoll(readGame(raw(1, { turn: turn(1) }))), true);
  assert.equal(pendingSteal(alice), "loadedDice");
  assert.equal(pendingSteal(bob), null);
});

await check("lecture de stealResolved : choix, temps écoulé, champs absents, refus incohérents", () => {
  assert.deepEqual(resolved({ kept: true, dropped: "doubleSprint", stolen: "loadedDice" }),
    { type: "stealResolved", version: 41, playerId: 1, kept: true, dropped: "doubleSprint", stolen: "loadedDice", automatic: false });
  assert.deepEqual(resolved({ kept: false }),
    { type: "stealResolved", version: 41, playerId: 1, kept: false, dropped: null, stolen: null, automatic: false });
  assert.equal(resolved({ kept: false, automatic: true }).automatic, true);
  for (const wrong of [{}, { kept: "oui" }, { kept: true, automatic: true }, { kept: true, dropped: 2 }]) {
    assert.equal(resolved(wrong), undefined);
  }
});

await check("journal : le Voleur, le volé, les autres, le temps écoulé", () => {
  const say = (fields, game) => describeEvent(resolved(fields), game);
  const carol = readGame({ ...raw(2), you: 3, players: [...raw(2).players, player(3, 2, "blue", "Carol", pawns([null, 0, 0, 0]), 2)] });
  assert.equal(say({ kept: true, dropped: "doubleSprint", stolen: "loadedDice" }, alice),
    "Vous gardez Dé pipé et jetez Sprint double.");
  assert.equal(say({ kept: false, dropped: null, stolen: "loadedDice" }, alice), "Vous jetez la carte volée (Dé pipé).");
  assert.equal(say({ kept: true, stolen: "loadedDice" }, bob), "Alice garde votre Dé pipé et jette une carte.");
  assert.equal(say({ kept: false, stolen: "loadedDice" }, bob), "Alice jette votre Dé pipé.");
  assert.equal(say({ kept: true }, carol), "Alice garde la carte volée et jette une carte.");
  assert.equal(say({ kept: false }, carol), "Alice jette la carte volée.");
  for (const game of [alice, bob, carol]) {
    assert.equal(say({ kept: false, automatic: true }, game), "Temps écoulé : la carte volée part à la défausse.");
  }
});

await check("phrases de la recharge : tuile, nom pour le lecteur d'écran, liste des joueurs", () => {
  assert.equal(cooldownText(3), "Recharge : encore 3 tours");
  assert.equal(cooldownText(1), "Recharge : encore 1 tour");
  assert.equal(cooldownLabel("Mage", "Échange téléporté", 2), "Mage : Échange téléporté en recharge, encore 2 tours");
  assert.deepEqual(cooldownNotes(bob.players[1]), ["Chevalier : recharge 2", "Mage : recharge 1"]);
  assert.deepEqual(cooldownNotes(readGame(raw(1, { turn: turn(1) })).players[0]), ["Voleur : recharge 3"]);
  assert.equal(keepLabel("loadedDice", "pitTrap"), "Garder Dé pipé et jeter Fosse piégée");
});

await check("envoi du choix : jeter la carte volée ou une de mes cartes, un seul envoi, indice vérifié", async () => {
  const store = createGameStore();
  const sent = [];
  const controls = createTurnControls({
    store, send: (action) => new Promise((resolve, reject) => sent.push({ action, resolve, reject })), announce: () => {},
  });
  controls.resume(alice);
  const shown = () => store.getState().controls;
  assert.deepEqual([shown().canRoll, shown().rollReason, shown().steal], [false, STEAL_WAIT_REASON, { card: "loadedDice" }]);
  controls.chooseSteal(4);
  controls.chooseSteal(-1);
  controls.chooseSteal("0");
  assert.equal(sent.length, 0);
  controls.chooseSteal(1);
  controls.chooseSteal(null);
  assert.deepEqual(sent.map(({ action }) => action), [{ type: "stealChoice", version: 40, drop: 1 }]);
  // Les autres joueurs n'ont rien à choisir.
  const other = createGameStore();
  const bobSent = [];
  const bobControls = createTurnControls({ store: other, send: (action) => { bobSent.push(action); return new Promise(() => {}); }, announce: () => {} });
  bobControls.resume(bob);
  bobControls.chooseSteal(null);
  assert.deepEqual([bobSent.length, other.getState().controls.steal], [0, null]);
});

console.log(`\n${passed} vérifications réussies.`);
