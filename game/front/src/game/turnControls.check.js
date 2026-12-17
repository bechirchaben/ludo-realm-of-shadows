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
const pawns = (...progress) => progress.map((value, pawn) => ({ pawn, progress: value, character: CHARACTER_IDS[pawn] }));
const game = (version, turn) => ({
  version,
  you: 3,
  status: "playing",
  // Bob (vert) part de la case 28 du circuit : son Mage en 0 est en case 28, son Cheval en 5 en case 33.
  players: [
    { id: 3, name: "Alice", camp: "red", pawns: pawns(10, 20, 30, null) },
    { id: 5, name: "Bob", camp: "green", pawns: pawns(5, null, 0, null) },
  ],
  turn: { powerUsed: false, powers: [], ...turn },
});
const toRoll = (version, powers = []) => game(version, { playerId: 3, step: "roll", face: null, moves: [], powers });
const move = (pawn, to, trot = false) => ({ pawn, to, bounced: false, trot, jump: false, captured: [] });
// Face 3 : le Cheval fait 4 cases au trot. C'est le serveur qui le dit, pas l'écran.
const toMove = (version) => game(version, { playerId: 3, step: "move", face: 3, moves: [move(0, 14, true), move(1, 23)] });
// Pouvoirs proposés par le serveur (l'écran ne vérifie pas les distances) : le Chevalier
// repousse le Cheval de Bob ; le Mage échange avec le Cheval ou avec le Mage de Bob.
const target = (playerId, pawn, to, targetTo) => ({ playerId, pawn, to, targetTo, captured: [], resisted: [] });
const POWERS = [
  { power: "shieldBash", pawn: 1, targets: [target(5, 0, 20, 2)] },
  { power: "swap", pawn: 2, targets: [target(5, 0, 33, 2), target(5, 2, 28, 2)] },
];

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
  return { controls, sent, spoken, shown: () => store.getState().controls, targets: () => store.getState().targets };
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
  const { controls, sent, shown, targets } = harness();
  controls.resume(toMove(5));
  assert.deepEqual(shown().choices[0], {
    pawn: 0, campId: "red", characterId: "horse", text: "Cheval : avancer de 4 cases (trot)",
  });
  assert.equal(shown().choices.length, 2);
  controls.preview(0);
  assert.deepEqual(targets(), ["circuit-14"]);
  controls.preview(1);
  assert.deepEqual(targets(), ["circuit-23"]);
  controls.preview(3);
  assert.deepEqual(targets(), []);
  controls.play(2); // pas jouable
  assert.equal(sent.length, 0);
  assert.deepEqual(shown().powers, [], "aucun pouvoir pendant le déplacement");
  controls.usePower("swap:2:5:0");
  assert.equal(sent.length, 0);
  controls.preview(1);
  controls.play(1);
  assert.deepEqual(targets(), [], "aperçu effacé pendant l'envoi");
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

await check("pouvoirs avant mon lancer : un bouton par cible, avec son aperçu", async () => {
  const { controls, shown, targets } = harness();
  controls.resume(toRoll(4, POWERS));
  assert.equal(shown().canRoll, true, "on peut aussi lancer sans pouvoir");
  assert.deepEqual(shown().powers.map(({ key, text }) => [key, text]), [
    ["shieldBash:1:5:0", "Chevalier\u00a0: repousser le Cheval de Bob de 3 cases"],
    ["swap:2:5:0", "Mage\u00a0: échanger sa place avec le Cheval de Bob, 3 cases plus loin"],
    ["swap:2:5:2", "Mage\u00a0: échanger sa place avec le Mage de Bob, 2 cases en arrière"],
  ]);
  assert.deepEqual(shown().powers[0], {
    key: "shieldBash:1:5:0", campId: "red", characterId: "knight", text: shown().powers[0].text,
  });
  // Bob (vert) part de la case 28 : son Cheval repoussé en 2 arrive case 30.
  controls.previewPower("shieldBash:1:5:0");
  assert.deepEqual(targets(), ["circuit-30"]);
  // Échange : la cible arrive à la place du Mage, le Mage à celle de la cible.
  controls.previewPower("swap:2:5:0");
  assert.deepEqual(targets(), ["circuit-30", "circuit-33"]);
  controls.previewPower("swap:2:5:3");
  assert.deepEqual(targets(), []);
  controls.previewPower(null);
  assert.deepEqual(targets(), []);
});

await check("utiliser un pouvoir : un seul envoi, au format du contrat", async () => {
  const { controls, sent, shown, targets } = harness();
  controls.usePower("swap:2:5:0"); // aucun état reçu : sans effet
  controls.resume(toRoll(4, POWERS));
  controls.usePower("swap:2:5:9"); // cible inconnue
  assert.equal(sent.length, 0);
  controls.previewPower("swap:2:5:0");
  controls.usePower("swap:2:5:0");
  controls.usePower("swap:2:5:0");
  controls.roll();
  assert.deepEqual(sent.map(({ action }) => action), [
    { type: "power", power: "swap", pawn: 2, target: { playerId: 5, pawn: 0 }, version: 4 },
  ]);
  assert.deepEqual([shown().isBusy, shown().canRoll, shown().powers.length], [true, false, 3]);
  assert.deepEqual(targets(), [], "aperçu effacé pendant l'envoi");
  // Réponse : pouvoir utilisé, il ne reste qu'à lancer.
  sent[0].resolve(true);
  controls.resume(game(5, { playerId: 3, step: "roll", face: null, moves: [], powerUsed: true }));
  await tick();
  assert.deepEqual([shown().isBusy, shown().canRoll, shown().powers], [false, true, []]);
});

await check("pouvoir refusé : message et annonce ; pas de pouvoir au tour d'un autre", async () => {
  const { controls, sent, spoken, shown } = harness();
  controls.resume(toRoll(4, POWERS));
  controls.usePower("shieldBash:1:5:0");
  sent[0].reject(new ApiError(422, "ILLEGAL_POWER"));
  await tick();
  assert.equal(shown().message.text, "Ce pouvoir ne peut pas être utilisé maintenant.");
  assert.deepEqual(spoken, [shown().message.text]);
  controls.resume(game(6, { playerId: 5, step: "roll", face: null, moves: [], powers: POWERS }));
  assert.deepEqual([shown().powers, shown().canRoll], [[], false]);
  controls.usePower("shieldBash:1:5:0");
  assert.equal(sent.length, 1);
});

console.log(`\n${passed} vérifications réussies.`);
