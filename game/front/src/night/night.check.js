// Contrôle du Tour Nocturne (docs/api.md, règles 30 à 37), sans navigateur ni serveur :
// lecture des nouveaux champs, phrases du journal, choix du Coup de bouclier à l'aveugle,
// raisons « impossible la nuit », plateau et déroulé. Lancement depuis la racine du projet :
//   node game/front/src/night/night.check.js

import assert from "node:assert/strict";
import { readEvents, readGame } from "../api/responses.js";
import { syncPawns } from "../board/boardState.js";
import { describeAttack, isAttackOnMe } from "../cards/attackNews.js";
import { PAWN_POWER_MS } from "../config/constants.js";
import { cardReason, powerReason, REASONS } from "../game/availability.js";
import { animationDuration } from "../game/eventPlayer.js";
import { describeEvent } from "../game/gameMessages.js";
import { createGameStore } from "../game/gameStore.js";
import { createGameView } from "../game/gameView.js";
import { choiceText } from "../game/moveMessages.js";
import { countPawns } from "../players/playerStats.js";
import { powerOptions } from "../powers/powerOptions.js";
import { boardLabel, phaseClasses, phaseShift } from "./nightBoard.js";
import { clockText, describePhaseEvent } from "./nightMessages.js";
import { readClock } from "./nightResponse.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const N = null;
const pawns = (progress, hidden = [false, false, false, false]) =>
  progress.map((value, pawn) => ({ pawn, character: IDS[pawn], progress: value, shielded: false, hidden: hidden[pawn] }));
const player = (id, seat, camp, name, list) => ({
  id, seat, camp, name, rank: null, left: false, handCount: 1, cursed: false, skipNext: false, pawns: list,
});
const turn = (playerId, extra = {}) => ({
  playerId, step: "roll", face: null, sixesInARow: 0, moves: [], powerUsed: false, powers: [], cardPlayed: false,
  cards: [], loadedFace: null, bonus: false, sprintPending: false, remainingMs: 50000, durationMs: 60000, ...extra,
});
// Moi : Alice (rouge, 1), Chevalier en 20. Bob (vert, 2) : deux héros cachés par la nuit.
const raw = (extra = {}) => ({
  id: 1, code: "ABCDEF", status: "playing", version: 30, you: 1, hostId: 1, rematch: false,
  players: [
    player(1, 1, "red", "Alice", pawns([N, 20, 0, 12])),
    player(2, 3, "green", "Bob", pawns([N, N, N, 60], [false, true, true, false])),
  ],
  turn: turn(1), lastRoll: null, hand: ["forcePush"], traps: [], deck: { remaining: 5, discarded: 0 },
  clock: { phase: "night", round: 6, roundsLeft: 2 },
  ...extra,
});
const night = readGame(raw());
const event = (type, fields) => ({ type, version: 31, playerId: 2, ...fields });

await check("lecture : jour et nuit, héros cachés, pas de l'ombre ; serveur d'avant la nuit toléré", () => {
  assert.deepEqual(night.clock, { phase: "night", round: 6, roundsLeft: 2 });
  assert.deepEqual(night.players[1].pawns.map(({ hidden }) => hidden), [false, true, true, false]);
  assert.equal(readClock(undefined), null);
  assert.equal(readClock(null), null);
  for (const clock of [{ phase: "dusk", round: 1, roundsLeft: 1 }, { phase: "night", round: 6, roundsLeft: 3 },
    { phase: "day", round: 0, roundsLeft: 5 }, "nuit"]) {
    assert.throws(() => readClock(clock), /jour et nuit/);
  }
  // Un héros caché n'a ni position ni protection.
  const shown = raw();
  shown.players[1].pawns[1].progress = 14;
  assert.throws(() => readGame(shown), /caché/);
  const old = raw({ clock: undefined });
  old.players[0].pawns.forEach((pawn) => { delete pawn.hidden; });
  assert.equal(readGame(old).clock, null);
  assert.equal(readGame(old).players[0].pawns[0].hidden, false);
  const moving = readGame(raw({ turn: turn(1, { step: "move", face: 4,
    moves: [{ pawn: 3, to: 18, bounced: false, trot: false, shadow: true, jump: false, captured: [] }] }) }));
  assert.equal(moving.turn.moves[0].shadow, true);
  assert.equal(choiceText(moving, moving.turn.moves[0]), "Voleur\u00a0: avancer de 6 cases (pas de l'ombre, +2)");
});

await check("lecture des événements cachés : déplacement, arrivée, échange, piège, coup à l'aveugle", () => {
  const events = readEvents([
    event("moved", { hidden: true, pawn: N, from: N, to: N, bounced: false, trot: false, shadow: false, jump: false,
      captured: [{ playerId: 1, pawn: 3 }], resisted: [], arrived: false, extraRoll: true }),
    event("moved", { hidden: true, pawn: 2, from: N, to: 60, bounced: false, trot: false, jump: false,
      captured: [], resisted: [], arrived: true, extraRoll: false }),
    event("moved", { hidden: true, pawn: 1, from: N, to: N, bounced: false, trot: false, jump: false,
      captured: [], resisted: [], arrived: false }), // personnage donné sans arrivée : mal formé
    event("powerUsed", { power: "swap", hidden: true, pawn: N, target: N, from: N, to: N, targetFrom: N, targetTo: N,
      captured: [], resisted: [] }),
    event("trapTriggered", { ownerId: 1, card: "pitTrap", square: N, pawn: N, from: N, to: N, turnLost: true, hidden: true }),
    event("trapTriggered", { ownerId: 1, card: "pitTrap", square: 4, pawn: N, from: N, to: N, turnLost: true, hidden: true }),
    event("powerUsed", { power: "shieldBash", blind: true, side: "ahead", pawn: 1, target: N, from: N, to: N,
      targetFrom: N, targetTo: N, captured: N, resisted: N }),
    event("phaseChanged", { phase: "night", round: 6 }),
    event("phaseChanged", { phase: "evening", round: 6 }),
  ]);
  assert.deepEqual(events.map(({ type, hidden, blind }) => `${type}:${hidden ?? blind}`), [
    "moved:true", "moved:true", "powerUsed:true", "trapTriggered:true", "powerUsed:true", "phaseChanged:undefined",
  ]);
  assert.deepEqual(events[4].captured, [], "captured null : liste vide");
  const [moved] = readEvents([event("moved", { pawn: 3, from: 10, to: 16, bounced: false, trot: false, jump: false,
    captured: [], resisted: [], arrived: false, extraRoll: false })]);
  assert.deepEqual([moved.shadow, moved.hidden], [false, false], "d'avant la nuit : ni pas de l'ombre ni caché");
});

await check("journal : héros caché, capture surprise, pas de l'ombre, échange, piège, nuit et jour", () => {
  const say = (type, fields) => describeEvent(readEvents([event(type, fields)])[0], night);
  const hiddenMove = { hidden: true, pawn: N, from: N, to: N, bounced: false, trot: false, jump: false,
    captured: [], resisted: [], arrived: false, extraRoll: false };
  assert.equal(say("moved", hiddenMove), "Bob déplace un héros.");
  const surprise = readEvents([event("moved", { ...hiddenMove, captured: [{ playerId: 1, pawn: 3 }] })])[0];
  assert.equal(describeEvent({ ...surprise, night: true }, night), "Bob déplace un héros. Il capture votre Voleur dans la nuit.");
  const mine = readEvents([{ type: "moved", version: 32, playerId: 1, pawn: 3, from: 12, to: 18, bounced: false,
    trot: false, shadow: true, jump: false, captured: [{ playerId: 2, pawn: 2 }], resisted: [], arrived: false, extraRoll: true }])[0];
  assert.equal(describeEvent({ ...mine, night: true }, night),
    "Votre Voleur avance de 6 cases au pas de l'ombre (+2). Il capture le Mage de Bob dans la nuit. Vous relancez le dé.");
  assert.equal(say("moved", { ...hiddenMove, pawn: 3, to: 60, arrived: true }), "Le Voleur de Bob est arrivé dans la Zone de Victoire !");
  assert.equal(say("powerUsed", { power: "swap", hidden: true }), "Bob fait un échange dans la nuit.");
  assert.equal(say("trapTriggered", { ownerId: 1, card: "pitTrap", square: N, pawn: N, from: N, to: N, turnLost: true, hidden: true }),
    "Un héros de Bob tombe dans un piège\u00a0: Bob perd son prochain tour.");
  assert.equal(say("phaseChanged", { phase: "night", round: 6 }), describePhaseEvent({ phase: "night" }));
  assert.match(describePhaseEvent({ phase: "night" }), /^La nuit tombe\u00a0: vous ne voyez plus que vos héros/);
  assert.match(describePhaseEvent({ phase: "day" }), /^Le jour se lève/);
});

await check("coup à l'aveugle : celui qui frappe, les autres, le repoussé (et sa fenêtre)", () => {
  const blind = { power: "shieldBash", blind: true, side: "behind", pawn: 1, from: 20, to: 20, target: N,
    targetFrom: N, targetTo: N, captured: N, resisted: N };
  const byMe = readEvents([{ ...event("powerUsed", blind), playerId: 1 }])[0];
  assert.equal(describeEvent(byMe, night), "Vous donnez un Coup de bouclier dans la nuit (derrière).");
  // Le repoussé retombe sur mon Mage : le serveur me dit seulement que mon Mage est capturé.
  const onMyMage = readEvents([{ ...event("powerUsed", { ...blind, captured: [{ playerId: 1, pawn: 2 }] }), playerId: 1 }])[0];
  assert.equal(describeEvent(onMyMage, night),
    "Vous donnez un Coup de bouclier dans la nuit (derrière). Capture : votre Mage, retour à l'écurie.");
  const byBob = readEvents([event("powerUsed", { ...blind, from: N, to: N })])[0];
  assert.equal(describeEvent(byBob, night), "Bob donne un Coup de bouclier dans la nuit.");
  assert.equal(isAttackOnMe(byBob, 1), false, "rien ne dit qu'il m'a touché");
  const onMe = readEvents([event("powerUsed", { ...blind, from: N, to: N, target: { playerId: 1, pawn: 3 },
    targetFrom: 12, targetTo: 9, captured: [], resisted: [] })])[0];
  assert.equal(describeEvent(onMe, night),
    "Dans la nuit, le Chevalier de Bob repousse votre Voleur de 3 cases (Coup de bouclier).");
  assert.equal(isAttackOnMe(onMe, 1), true);
  assert.deepEqual(describeAttack(onMe, night).text,
    "Dans la nuit, le Chevalier de Bob a repoussé votre Voleur de 3 cases avec un Coup de bouclier.");
});

await check("pouvoirs la nuit : deux côtés pour le Chevalier, raisons « impossible la nuit »", () => {
  const blindPower = { power: "shieldBash", pawn: 1, targets: [], blind: true, sides: ["ahead", "behind"] };
  const game = readGame(raw({ turn: turn(1, { powers: [blindPower] }) }));
  assert.deepEqual(game.turn.powers, [blindPower]);
  const [block] = powerOptions(game);
  assert.match(block.title, /vous ne saurez pas si vous touchez quelqu'un/);
  assert.equal(block.blind, true); // la tuile dit « choisir un côté » (powers/powerPanel.js)
  assert.deepEqual(block.options.map(({ text, action, places }) => [text, action, places]), [
    ["Frapper devant", { power: "shieldBash", pawn: 1, side: "ahead" }, ["circuit-21"]],
    ["Frapper derrière", { power: "shieldBash", pawn: 1, side: "behind" }, ["circuit-19"]],
  ]);
  // Sur sa case de départ, derrière lui : la dernière case du camp précédent.
  const atStart = readGame(raw({ turn: turn(1, { powers: [{ ...blindPower, pawn: 2 }] }) }));
  assert.deepEqual(powerOptions(atStart)[0].options[1].places, ["circuit-55"]);
  assert.throws(() => readGame(raw({ turn: turn(1, { powers: [{ ...blindPower, sides: ["left"] }] }) })), /aveugle/);
  assert.equal(cardReason(night, "forcePush"), REASONS.night);
  assert.equal(powerReason(night, 3, "steal"), REASONS.night);
  assert.equal(REASONS.night, "impossible la nuit");
  const day = readGame(raw({ clock: { phase: "day", round: 2, roundsLeft: 4 } }));
  assert.notEqual(cardReason(day, "forcePush"), REASONS.night);
});

await check("compteur, plateau de nuit et héros cachés", () => {
  assert.deepEqual([
    clockText({ phase: "day", roundsLeft: 5 }), clockText({ phase: "day", roundsLeft: 1 }),
    clockText({ phase: "night", roundsLeft: 2 }), clockText({ phase: "night", roundsLeft: 1 }),
  ], ["Nuit dans 5 tours", "Nuit au prochain tour", "Nuit\u00a0: encore 2 tours", "Nuit\u00a0: dernier tour"]);
  assert.deepEqual([phaseShift(null, "night"), phaseShift("day", "night"), phaseShift("night", "day"), phaseShift("day", "day")],
    [null, "dusk", "dawn", null]);
  assert.deepEqual(phaseClasses("night", "dusk"), ["board--night", "board--dusk"]);
  assert.match(boardLabel("night"), /seuls vos héros sont visibles/);
  assert.equal(boardLabel(null), "Plateau de jeu");
  const places = syncPawns([], night.players).map(({ key, place }) => `${key}@${place}`);
  assert.deepEqual(places.filter((text) => text.startsWith("green")),
    ["green:0@base-green-0", "green:1@null", "green:2@null", "green:3@home-green-5"], "cachés : dessinés nulle part");
  assert.deepEqual(countPawns(night.players[1].pawns), { stable: 1, path: 2, finished: 1 });
});

await check("déroulé : rien n'est animé de ce qui est caché ; capture de nuit ; bandeau demandé", async () => {
  const store = createGameStore();
  const said = [];
  const view = createGameView({
    store, controls: { pause() {}, resume() {} }, announce: (text) => said.push(text), setTitle() {},
    canAnimate: () => true, takesFocus: false,
  });
  const [hiddenMove, hiddenSwap, blindByBob, phase] = readEvents([
    event("moved", { hidden: true, pawn: N, from: N, to: N, bounced: false, trot: false, jump: false,
      captured: [{ playerId: 1, pawn: 3 }], resisted: [], arrived: false, extraRoll: true }),
    event("powerUsed", { power: "swap", hidden: true }),
    event("powerUsed", { power: "shieldBash", blind: true, side: N, pawn: 1, target: N, from: N, to: N,
      targetFrom: N, targetTo: N, captured: N, resisted: N }),
    event("phaseChanged", { phase: "day", round: 8 }),
  ]);
  assert.equal(animationDuration([hiddenMove, hiddenSwap, blindByBob]), 0);
  const update = { game: night, events: [], receivedAt: 0 };
  view.settle(update, true);
  for (const item of [hiddenMove, hiddenSwap, blindByBob]) await view.animate(item, update, new AbortController().signal);
  assert.deepEqual(store.getState().slides, [], "aucun glissement");
  view.report(hiddenMove, update);
  assert.equal(store.getState().journal[0].text, "Bob déplace un héros. Il capture votre Voleur dans la nuit. Bob relance.");
  view.report(phase, update);
  assert.deepEqual(store.getState().phaseNews, { phase: "day" });
  view.report(hiddenMove, update);
  assert.equal(store.getState().journal[0].text, "Bob déplace un héros. Capture : votre Voleur, retour à l'écurie. Bob relance.",
    "après le lever du jour, plus de surprise");
  // Le repoussé, lui, voit son héros glisser.
  const onMe = readEvents([event("powerUsed", { power: "shieldBash", blind: true, side: N, pawn: 1, target: { playerId: 1, pawn: 3 },
    from: N, to: N, targetFrom: 12, targetTo: 9, captured: [], resisted: [] })])[0];
  assert.equal(animationDuration([onMe]), PAWN_POWER_MS);
});

console.log(`\n${passed} vérifications réussies.`);
