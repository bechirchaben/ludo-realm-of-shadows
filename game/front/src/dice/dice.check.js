// Contrôle de la lecture des lancers et de leurs phrases, sans navigateur ni
// serveur. Lancement depuis la racine du projet :
//   node game/front/src/dice/dice.check.js

import assert from "node:assert/strict";
import { describeRoll, diceLabel, lastRollText, readLastRoll, readRoll } from "./rollResponse.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const roll = {
  face: 4, extraRoll: false, sixesInARow: 0, turnCancelled: false, noMovePossible: false, loaded: false, cursed: false,
};
const bob = { name: "Bob", isYou: false };
const you = { name: "Alice", isYou: true };

check("un lancer conforme est lu, les champs inconnus sont ignorés", () => {
  for (let face = 1; face <= 6; face++) assert.equal(readRoll({ ...roll, face }).face, face);
  assert.deepEqual(readRoll({ ...roll, type: "rolled", futurChamp: true }), roll);
});

check("un lancer mal formé est refusé", () => {
  const { noMovePossible, ...incomplete } = roll;
  for (const broken of [null, [], {}, incomplete, { ...roll, face: 0 }, { ...roll, face: 7 },
    { ...roll, face: 3.5 }, { ...roll, face: "4" }, { ...roll, extraRoll: "non" },
    { ...roll, sixesInARow: 4 }, { ...roll, turnCancelled: 1 }, { ...roll, loaded: "oui" }, { ...roll, cursed: null }]) {
    assert.equal(readRoll(broken), null);
  }
});

check("lancer d'avant les cartes : ni Dé pipé ni Lancer maudit", () => {
  const { loaded, cursed, ...old } = roll;
  assert.deepEqual(readRoll(old), roll);
  assert.equal(readRoll({ ...roll, loaded: true }).loaded, true);
  assert.equal(readRoll({ ...roll, cursed: true }).cursed, true);
});

check("phrases : face choisie par un Dé pipé, ou divisée par un Lancer maudit", () => {
  assert.equal(describeRoll({ ...roll, face: 6, loaded: true }, you), "Vous avez fait 6, grâce au Dé pipé.");
  assert.equal(describeRoll({ ...roll, face: 2, cursed: true }, bob), "Bob a fait 2, divisé par 2 par le Lancer maudit.");
});

check("dernier lancer : null avant le premier, sinon joueur et face", () => {
  assert.equal(readLastRoll(null), null);
  assert.deepEqual(readLastRoll({ playerId: 3, face: 6, autre: 1 }), { playerId: 3, face: 6 });
  for (const broken of [undefined, {}, { playerId: 3 }, { playerId: 0, face: 2 }, { playerId: 3, face: 9 }]) {
    assert.throws(() => readLastRoll(broken));
  }
});

check("phrases : lancer simple, pour les autres et pour soi", () => {
  assert.equal(describeRoll(roll, bob), "Bob a fait 4.");
  assert.equal(describeRoll(roll, you), "Vous avez fait 4.");
  assert.equal(describeRoll({ ...roll, face: 6, extraRoll: true }, you), "Vous avez fait 6.");
});

check("phrases : aucun déplacement, relance immédiate, troisième 6 cité seul", () => {
  assert.equal(describeRoll({ ...roll, face: 3, noMovePossible: true }, bob),
    "Bob a fait 3. Aucun déplacement possible.");
  assert.equal(describeRoll({ ...roll, face: 6, extraRoll: true, noMovePossible: true }, bob),
    "Bob a fait 6. Aucun déplacement possible. Bob relance.");
  assert.equal(describeRoll({ ...roll, face: 6, extraRoll: true, noMovePossible: true }, you),
    "Vous avez fait 6. Aucun déplacement possible. Vous relancez.");
  assert.equal(describeRoll({ ...roll, face: 6, sixesInARow: 3, turnCancelled: true, noMovePossible: true }, bob),
    "Bob a fait 6. Troisième 6 de suite : le tour s'arrête.");
});

check("textes du dé", () => {
  assert.equal(diceLabel(0), "Dé : pas encore lancé");
  assert.equal(diceLabel(5), "Dé : 5");
  assert.equal(lastRollText(null, null), "Pas encore de lancer");
  assert.equal(lastRollText({ playerId: 2, face: 4 }, bob), "Dernier lancer : Bob, 4");
  assert.equal(lastRollText({ playerId: 1, face: 6 }, you), "Dernier lancer : vous, 6");
});

console.log(`\n${passed} vérifications réussies.`);
