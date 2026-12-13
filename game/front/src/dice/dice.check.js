// Contrôle du dé de démonstration et de la lecture des réponses, sans
// navigateur ni serveur. Lancement depuis la racine du projet :
//   node game/front/src/dice/dice.check.js
// Affiche chaque vérification ; s'arrête avec un code d'erreur au premier échec.

import assert from "node:assert/strict";
import { createDemoRollSource } from "./demoRollSource.js";
import {
  readRollResponse,
  describeRoll,
  diceLabel,
  rollErrorMessage,
  ROLL_ERROR_MESSAGES,
  ROLL_ERROR_TEXT,
} from "./rollResponse.js";
import { DICE_FACES, DICE_DEMO_PLAYER_ID, TURN_STEPS } from "../config/constants.js";

const ROLLS = 6000;
// Chaque face est attendue ROLLS / 6 = 1000 fois. L'écart type vaut environ
// 29 : une marge de 15 % (150) ne peut échouer que par une vraie erreur.
const TOLERANCE = 0.15;

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const source = createDemoRollSource({ delayMs: 0 });
const responses = await Promise.all(Array.from({ length: ROLLS }, () => source()));

check("chaque réponse a la forme exacte du contrat (roll, version, step, activePlayerId)", () => {
  for (const response of responses) {
    assert.deepEqual(Object.keys(response).sort(), ["activePlayerId", "roll", "step", "version"]);
    assert.deepEqual(Object.keys(response.roll).sort(),
      ["extraRoll", "face", "noMovePossible", "sixesInARow", "turnCancelled"]);
    assert.deepEqual(readRollResponse(response), response);
  }
});

check("la démonstration n'applique aucune règle (ni relance ni 6 comptés, step = move, même joueur)", () => {
  for (const { roll, step, activePlayerId } of responses) {
    assert.equal(roll.extraRoll, false);
    assert.equal(roll.sixesInARow, 0);
    assert.equal(roll.turnCancelled, false);
    assert.equal(roll.noMovePossible, false);
    assert.equal(step, "move");
    assert.equal(activePlayerId, DICE_DEMO_PLAYER_ID);
  }
});

check(`les versions sont incrémentées : 1 à ${ROLLS}, sans doublon`, () => {
  const versions = responses.map((response) => response.version).sort((a, b) => a - b);
  assert.deepEqual(versions, Array.from({ length: ROLLS }, (_, i) => i + 1));
});

const counts = new Map(Array.from({ length: DICE_FACES }, (_, i) => [i + 1, 0]));
for (const { roll } of responses) {
  counts.set(roll.face, (counts.get(roll.face) ?? 0) + 1);
}

check(`les faces sont des entiers de 1 à ${DICE_FACES}`, () => {
  assert.equal(counts.size, DICE_FACES);
  for (const { roll } of responses) assert.ok(Number.isInteger(roll.face) && roll.face >= 1 && roll.face <= DICE_FACES);
});

check(`répartition à peu près uniforme sur ${ROLLS} tirages (± ${TOLERANCE * 100} %)`, () => {
  const expected = ROLLS / DICE_FACES;
  console.log(`    répartition : ${[...counts].map(([face, n]) => `${face} → ${n}`).join(", ")}`);
  for (const n of counts.values()) {
    assert.ok(Math.abs(n - expected) <= expected * TOLERANCE, `${n} au lieu d'environ ${expected}`);
  }
});

check("une réponse hors contrat est refusée", () => {
  const valid = {
    roll: { face: 4, extraRoll: false, sixesInARow: 0, turnCancelled: false, noMovePossible: false },
    version: 1,
    step: "move",
    activePlayerId: 7,
  };
  for (const step of TURN_STEPS) assert.equal(readRollResponse({ ...valid, step }).step, step);
  assert.deepEqual(readRollResponse({ ...valid, futurChamp: true }), valid, "un champ en plus est ignoré");
  const { noMovePossible, ...rollWithoutNoMove } = valid.roll;
  const { activePlayerId, ...withoutPlayer } = valid;
  const broken = [
    null,
    {},
    { ...valid, roll: { ...valid.roll, face: 0 } },
    { ...valid, roll: { ...valid.roll, face: 7 } },
    { ...valid, roll: { ...valid.roll, face: 3.5 } },
    { ...valid, roll: { ...valid.roll, face: "4" } },
    { ...valid, roll: { ...valid.roll, extraRoll: "non" } },
    { ...valid, roll: { ...valid.roll, sixesInARow: 4 } },
    { ...valid, roll: rollWithoutNoMove },
    { ...valid, roll: { ...valid.roll, noMovePossible: 1 } },
    { ...valid, version: -1 },
    { ...valid, step: undefined },
    { ...valid, step: "fin" },
    { ...valid, step: "MOVE" },
    withoutPlayer,
    { ...valid, activePlayerId: "7" },
    { ...valid, activePlayerId: 7.5 },
    { ...valid, activePlayerId: 0 },
  ];
  for (const response of broken) assert.throws(() => readRollResponse(response));
});

check("cas d'exemple : phrases affichées et annoncées, avec les priorités", () => {
  const roll = { face: 4, extraRoll: false, turnCancelled: false, noMovePossible: false };
  assert.deepEqual(describeRoll(roll), { result: "Résultat : 4", announcement: "Dé : 4" });
  assert.deepEqual(describeRoll({ ...roll, face: 6, extraRoll: true }),
    { result: "Résultat : 6. Vous relancez", announcement: "Dé : 6. Vous relancez" });
  assert.deepEqual(describeRoll({ ...roll, face: 3, noMovePossible: true }),
    { result: "Résultat : 3. Aucun déplacement possible", announcement: "Dé : 3. Aucun déplacement possible" });
  // Aucun déplacement et relance : les deux sont cités.
  assert.deepEqual(describeRoll({ ...roll, face: 6, extraRoll: true, noMovePossible: true }), {
    result: "Résultat : 6. Aucun déplacement possible. Vous relancez",
    announcement: "Dé : 6. Aucun déplacement possible. Vous relancez",
  });
  // Le tour annulé est cité seul, même si d'autres indicateurs étaient vrais.
  const cancelled = { result: "Résultat : 6. Trois 6 de suite : tour annulé",
    announcement: "Dé : 6. Trois 6 de suite : tour annulé" };
  assert.deepEqual(describeRoll({ ...roll, face: 6, turnCancelled: true }), cancelled);
  assert.deepEqual(describeRoll({ ...roll, face: 6, extraRoll: true, noMovePossible: true, turnCancelled: true }),
    cancelled);
  assert.equal(diceLabel(0), "Dé : pas encore lancé");
  assert.equal(diceLabel(5), "Dé : 5");
});

check("message d'erreur selon le code du contrat", () => {
  const withCode = (code) => Object.assign(new Error("refusé"), { code });
  assert.equal(rollErrorMessage(withCode("NOT_YOUR_TURN")), "Ce n'est pas votre tour.");
  assert.equal(rollErrorMessage(withCode("WRONG_STEP")), "Ce n'est pas le moment de lancer le dé.");
  assert.equal(rollErrorMessage(withCode("GAME_NOT_PLAYING")), "La partie n'est pas en cours.");
  assert.equal(rollErrorMessage(withCode("STALE_VERSION")), "La partie a changé, rechargement nécessaire.");
  assert.equal(Object.keys(ROLL_ERROR_MESSAGES).length, 4);
  // Autres codes du contrat, code inconnu, pas de code, pas d'objet : message générique.
  for (const error of [withCode("UNAUTHENTICATED"), withCode("GAME_NOT_FOUND"), withCode("INVALID_ACTION"),
    withCode("toString"), withCode(undefined), new Error("réseau"), null, "texte"]) {
    assert.equal(rollErrorMessage(error), ROLL_ERROR_TEXT);
  }
  assert.equal(ROLL_ERROR_TEXT, "Le lancer a échoué, réessayez.");
});

console.log(`\n${passed} vérifications réussies.`);
