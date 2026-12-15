// Contrôle des commandes du joueur, sans navigateur ni serveur : on regarde ce
// qu'elles écrivent dans le store et ce qu'elles envoient.
//   node game/front/src/game/turnControls.check.js

import assert from "node:assert/strict";
import { ApiError, NetworkError } from "../api/apiErrors.js";
import { createGameStore } from "./gameStore.js";
import { createTurnControls } from "./turnControls.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const tick = () => new Promise((resolve) => setImmediate(resolve));
const CHARACTER_IDS = ["horse", "knight", "mage", "thief"];
const game = (version, turn) => ({
  version,
  you: 3,
  status: "playing",
  players: [{ id: 3, camp: "red", pawns: [10, 20, null, null].map((progress, pawn) => ({ pawn, progress, character: CHARACTER_IDS[pawn] })) }],
  turn,
});
const toRoll = (version) => game(version, { playerId: 3, step: "roll", face: null, moves: [] });
const move = (pawn, to, trot = false) => ({ pawn, to, bounced: false, trot, captured: [] });
// Face 3 : le Cheval fait 4 cases au trot. C'est le serveur qui le dit, pas l'écran.
const toMove = (version) => game(version, { playerId: 3, step: "move", face: 3, moves: [move(0, 14, true), move(1, 23)] });

/** Commandes dont chaque envoi attend une réponse donnée à la main. */
function harness() {
  const store = createGameStore();
  const sent = [];
  const spoken = [];
  const controls = createTurnControls({
    store,
    send: (action) => new Promise((resolve, reject) => sent.push({ action, resolve, reject })),
    announce: (text) => spoken.push(text),
  });
  return { controls, sent, spoken, shown: () => store.getState().controls, target: () => store.getState().target };
}

await check("mon lancer : bouton actif, un seul envoi malgré deux clics", async () => {
  const { controls, sent, shown } = harness();
  controls.roll(); // aucun état reçu : sans effet
  controls.resume(toRoll(4));
  assert.equal(shown().canRoll, true);
  controls.roll();
  controls.roll();
  assert.deepEqual(sent.map(({ action }) => action), [{ type: "roll", version: 4 }]);
  assert.deepEqual([shown().canRoll, shown().isBusy], [false, true]);
});

await check("mes personnages jouables : choix et aperçu, seulement quand c'est possible", async () => {
  const { controls, sent, shown, target } = harness();
  controls.resume(toMove(5));
  assert.deepEqual(shown().choices[0], {
    pawn: 0, campId: "red", characterId: "horse", text: "Cheval : avancer de 4 cases (trot)",
  });
  assert.equal(shown().choices.length, 2);
  controls.preview(0);
  assert.equal(target(), "circuit-14");
  controls.preview(1);
  assert.equal(target(), "circuit-23");
  controls.preview(3);
  assert.equal(target(), null);
  controls.play(2); // pas jouable
  assert.equal(sent.length, 0);
  controls.preview(1);
  controls.play(1);
  assert.equal(target(), null, "aperçu effacé pendant l'envoi");
  assert.deepEqual(sent[0].action, { type: "move", pawn: 1, version: 5 });
  assert.equal(shown().choices.length, 2, "les choix restent visibles");
});

await check("animation en cours : commandes en attente, puis selon le dernier état", async () => {
  const { controls, sent, shown } = harness();
  controls.resume(toRoll(4));
  controls.pause();
  controls.roll();
  assert.equal(sent.length, 0);
  assert.equal(shown().isBusy, true);
  controls.resume(toMove(5));
  assert.deepEqual([shown().isBusy, shown().canRoll, shown().version], [false, false, 5]);
});

await check("refus : message et annonce, on peut recommencer", async () => {
  const { controls, sent, spoken, shown } = harness();
  controls.resume(toMove(5));
  controls.play(0);
  sent[0].reject(new ApiError(422, "ILLEGAL_MOVE"));
  await tick();
  assert.equal(shown().message.text, "Ce personnage ne peut pas jouer cette face.");
  assert.deepEqual(spoken, [shown().message.text]);
  assert.equal(shown().isBusy, false);
  controls.play(0);
  assert.equal(shown().message, null, "l'ancien message part avec le nouvel envoi");
  sent[1].reject(new ApiError(409, "STALE_VERSION"));
  await tick();
  assert.deepEqual([shown().message, spoken.length], [null, 1]);
});

await check("panne arrivée après un nouvel état : message rattaché à cet état", async () => {
  const { controls, sent, shown } = harness();
  controls.resume(toRoll(4));
  controls.roll();
  controls.resume(toRoll(6));
  sent[0].reject(new NetworkError("coupé"));
  await tick();
  assert.equal(shown().message.version, 6);
});

console.log(`\n${passed} vérifications réussies.`);
