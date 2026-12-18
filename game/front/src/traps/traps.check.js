// Contrôle des pièges à l'écran, sans navigateur ni serveur : lecture des réponses
// (trapResponse.js), phrases (trapMessages.js), case commune → case du plateau et noms
// des cases (trapBoard.js), cases permises proposées (cards/cardOptions.js) et pose
// (game/turnControls.js).
//   node game/front/src/traps/traps.check.js

import assert from "node:assert/strict";
import { ApiError, toApiError } from "../api/apiErrors.js";
import { readEvents } from "../api/responses.js";
import { stopLabel } from "../board/boardModel.js";
import { circuitPlace, placeOf } from "../board/pawnPath.js";
import { cardOptions } from "../cards/cardOptions.js";
import { readTurnCards } from "../cards/cardResponse.js";
import { createGameStore } from "../game/gameStore.js";
import { describeEvent, isHighlight } from "../game/gameMessages.js";
import { createTurnControls } from "../game/turnControls.js";
import { trapMarks, trapNotes } from "./trapBoard.js";
import { SKIP_TEXT, TRAP_TAKEN_TEXT, describeTrapEvent, trapStory } from "./trapMessages.js";
import { readSkipNext, readSquares, readTraps } from "./trapResponse.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const player = (id, name, camp, progress) => ({
  id, name, camp, skipNext: false, pawns: IDS.map((character, pawn) => ({ pawn, character, progress: progress[pawn] })),
});
const N = null;
// Moi : Alice (rouge, 1). Bob (bleu, 2), Chloé (vert, 3).
const game = (turn = null, you = 1) => ({
  version: 8,
  you,
  status: "playing",
  players: [player(1, "Alice", "red", [N, 20, 30, 40]), player(2, "Bob", "blue", [7, N, 18, 22]),
    player(3, "Chloé", "green", [N, 16, N, 12])],
  turn,
  traps: [{ card: "pitTrap", square: 17 }],
});
const triggered = (on, owner, card) => ({
  type: "trapTriggered", version: 9, playerId: on, ownerId: owner, card, square: 32, pawn: 2,
  from: 18, to: card === "pitTrap" ? 18 : 13, turnLost: card === "pitTrap",
});

await check("lecture : mes pièges, mes cases permises, le tour sauté", () => {
  assert.deepEqual(readTraps([{ card: "pitTrap", square: 17, extra: 1 }, { card: "futureTrap", square: 3 }]),
    [{ card: "pitTrap", square: 17 }], "champ inconnu et carte inconnue laissés de côté");
  assert.throws(() => readTraps([{ card: "pitTrap", square: 56 }]), /pièges/);
  assert.throws(() => readTraps([{ card: "pitTrap", square: 4 }, { card: "spikeTrap", square: 4 }]), /pièges/);
  assert.throws(() => readTraps(undefined), /pièges/);
  assert.deepEqual(readSquares([1, 2, 5]), [1, 2, 5]);
  assert.equal(readSquares([]), null, "aucune case : carte pas proposée");
  assert.throws(() => readSquares([1, 1]), /cases/);
  const turn = { step: "roll", cardPlayed: false, loadedFace: null, bonus: false, sprintPending: false,
    cards: [{ card: "pitTrap", squares: [1, 2] }, { card: "spikeTrap", squares: [] }] };
  assert.deepEqual(readTurnCards(turn, { playerIds: [1, 2], isMine: true, hand: ["pitTrap", "spikeTrap"] }).cards,
    [{ card: "pitTrap", squares: [1, 2] }], "piège sans case : pas proposé");
  assert.deepEqual(readSkipNext({ skipNext: true }), { skipNext: true });
  assert.throws(() => readSkipNext({}), /tour sauté/);
});

await check("lecture des événements : la pose secrète pour les autres, le déclenchement pour tous", () => {
  const events = readEvents([
    { type: "trapSet", version: 3, playerId: 1, card: "spikeTrap", square: 17 },
    { type: "trapSet", version: 4, playerId: 2, card: null, square: null },
    { type: "trapSet", version: 5, playerId: 2, card: "pitTrap", square: null },
    { ...triggered(2, 1, "spikeTrap"), version: 6 },
    { ...triggered(2, 1, "spikeTrap"), version: 7, to: 20 },
    { type: "turnSkipped", version: 8, playerId: 2 },
  ]);
  assert.deepEqual(events.map(({ version }) => version), [3, 4, 6, 8], "mal formés : laissés de côté");
  assert.deepEqual(events[1], { type: "trapSet", version: 4, playerId: 2, card: null, square: null });
});

await check("case commune → case du plateau : la même que celle d'un héros de n'importe quel camp", () => {
  // Bob (bleu, place 2) part de la case 14 : sa progression 3 est la case commune 17.
  assert.equal(circuitPlace(17), placeOf("blue", 0, 3));
  assert.equal(circuitPlace(2), placeOf("pink", 1, 16), "rose (place 4) : (42 + 16) % 56 = 2");
  const marks = trapMarks([{ card: "pitTrap", square: 17 }, { card: "spikeTrap", square: 0 }]);
  assert.deepEqual([...marks], [["circuit-17", "pitTrap"], ["circuit-0", "spikeTrap"]]);
});

await check("noms des cases : mon piège, et les cases permises pendant une pose", () => {
  const traps = { marks: trapMarks([{ card: "pitTrap", square: 17 }]), spots: ["circuit-5"] };
  assert.deepEqual(trapNotes("circuit-17", traps), ["votre Fosse piégée"]);
  assert.deepEqual(trapNotes("circuit-5", traps), ["case permise pour le piège"]);
  assert.deepEqual(trapNotes("circuit-6", traps), []);
  assert.equal(stopLabel({ name: "Case 18" }, [], trapNotes("circuit-17", traps)), "Case 18, votre Fosse piégée, vide");
});

await check("journal : la pose (secrète pour les autres), le déclenchement, le tour sauté", () => {
  const seen = game();
  assert.equal(describeTrapEvent({ type: "trapSet", playerId: 1, card: "pitTrap", square: 17 }, seen),
    "Vous posez une Fosse piégée sur la case 18.");
  assert.equal(describeTrapEvent({ type: "trapSet", playerId: 2, card: null, square: null }, seen), "Bob pose un piège.");
  assert.equal(describeEvent(triggered(2, 1, "pitTrap"), seen),
    "Le Mage de Bob tombe dans votre Fosse piégée\u00a0: Bob perd son prochain tour.");
  assert.equal(describeEvent(triggered(2, 3, "spikeTrap"), seen),
    "Le Mage de Bob tombe sur la Case à pics de Chloé et recule de 5 cases.");
  assert.equal(describeEvent(triggered(1, 2, "pitTrap"), seen),
    "Votre Mage tombe dans la Fosse piégée de Bob\u00a0: votre tour s'arrête et vous passerez le prochain.");
  assert.equal(describeEvent({ type: "turnSkipped", playerId: 2 }, seen), "Bob passe son tour (Fosse piégée).");
  assert.equal(describeEvent({ type: "turnSkipped", playerId: 1 }, seen), "Vous passez ce tour (Fosse piégée).");
  assert.equal(isHighlight(triggered(2, 1, "pitTrap")), true);
  assert.equal(SKIP_TEXT, "Perdra son prochain tour (Fosse piégée)");
  // Près du départ, la Case à pics fait reculer de moins de 5 cases.
  assert.equal(trapStory({ ...triggered(1, 2, "spikeTrap"), from: 2, to: 0 }, seen),
    "Votre Mage est tombé sur la Case à pics de Bob\u00a0: il recule de 2 cases.");
});

// Mon tour, avant le lancer : la Fosse piégée peut se poser sur les cases 3, 18 et 41.
const myTurn = (version) => ({
  ...game({
    playerId: 1, step: "roll", face: null, moves: [], powerUsed: false, powers: [], cardPlayed: false,
    cards: [{ card: "pitTrap", squares: [2, 17, 40] }],
  }),
  version,
});

await check("cases permises : une par case donnée par le serveur, avec le corps exact de l'action", () => {
  const [block] = cardOptions(myTurn(8));
  assert.deepEqual(block.options.map(({ key, text, action, places }) => [key, text, action, places]), [
    ["pitTrap:2", "Case 3", { card: "pitTrap", square: 2 }, ["circuit-2"]],
    ["pitTrap:17", "Case 18", { card: "pitTrap", square: 17 }, ["circuit-17"]],
    ["pitTrap:40", "Case 41", { card: "pitTrap", square: 40 }, ["circuit-40"]],
  ]);
});

await check("pose : ouvrir, choisir une case permise, refus 422 puis une autre case, annuler", async () => {
  const store = createGameStore();
  const sent = [];
  const spoken = [];
  const controls = createTurnControls({
    store,
    send: (action) => new Promise((resolve, reject) => sent.push({ action, resolve, reject })),
    announce: (text) => spoken.push(text),
  });
  const trap = () => store.getState().controls.trap;
  controls.resume(myTurn(8));
  assert.equal(trap(), null);
  controls.placeTrap("circuit-17"); // pose pas ouverte : rien
  assert.equal(controls.startTrap("cursedRoll"), false, "pas une carte proposée");
  assert.equal(controls.startTrap("pitTrap"), true);
  assert.deepEqual(trap(), { card: "pitTrap", name: "Fosse piégée", places: ["circuit-2", "circuit-17", "circuit-40"] });
  controls.placeTrap("circuit-5"); // case non permise : jamais d'envoi
  assert.equal(sent.length, 0);
  controls.placeTrap("circuit-17");
  controls.placeTrap("circuit-17"); // envoi en cours : un seul
  assert.deepEqual(sent.map(({ action }) => action), [{ type: "card", card: "pitTrap", square: 17, version: 8 }]);
  // Le message du serveur est gardé dans l'erreur (format d'erreur unique, docs/api.md).
  const taken = toApiError(422, { error: { code: "ILLEGAL_CARD", message: "Un piège est déjà caché sur cette case.", details: {} } });
  assert.equal(taken.serverMessage, "Un piège est déjà caché sur cette case.");
  sent[0].reject(taken);
  await new Promise((resolve) => setImmediate(resolve));
  assert.equal(store.getState().controls.message.text, TRAP_TAKEN_TEXT);
  assert.equal(spoken.at(-1), TRAP_TAKEN_TEXT, "refus annoncé");
  assert.equal(trap().card, "pitTrap", "la carte reste, la pose aussi");
  // Un autre refus ILLEGAL_CARD : le message du serveur tel quel, sinon le message habituel.
  controls.placeTrap("circuit-2");
  sent[1].reject(new ApiError(422, "ILLEGAL_CARD", {}, "Cette case est protégée."));
  await new Promise((resolve) => setImmediate(resolve));
  assert.equal(store.getState().controls.message.text, "Cette case est protégée.");
  controls.placeTrap("circuit-2");
  sent[2].reject(new ApiError(422, "ILLEGAL_CARD"));
  await new Promise((resolve) => setImmediate(resolve));
  assert.equal(store.getState().controls.message.text, "Cette carte ne peut pas être jouée maintenant.");
  assert.equal(toApiError(422, { error: { code: "ILLEGAL_CARD", message: "  " } }).serverMessage, null);
  controls.placeTrap("circuit-40");
  assert.deepEqual(sent[3].action, { type: "card", card: "pitTrap", square: 40, version: 8 });
  sent[3].resolve(true);
  await new Promise((resolve) => setImmediate(resolve));
  controls.resume({ ...myTurn(9), turn: { ...myTurn(9).turn, cardPlayed: true, cards: [] } });
  assert.equal(trap(), null, "posé : la pose se ferme");
  controls.resume(myTurn(10));
  controls.startTrap("pitTrap");
  controls.cancelTrap();
  assert.equal(trap(), null, "annulée");
  controls.startTrap("pitTrap");
  controls.startTrap("pitTrap");
  assert.equal(trap(), null, "un second clic sur la carte referme la pose");
});

console.log(`\n${passed} vérifications réussies.`);
