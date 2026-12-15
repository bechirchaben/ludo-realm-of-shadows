// Contrôle des tournures françaises, sans navigateur ni serveur.
//   node game/front/src/utils/words.check.js

import assert from "node:assert/strict";
import { capitalize, listOf, ofName, plural } from "./words.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

check("élision : d'Alice, d'Élodie, de Bob", () => {
  assert.deepEqual(["Alice", "Élodie", "Bob"].map(ofName), ["d'Alice", "d'Élodie", "de Bob"]);
});

check("singulier et pluriel", () => {
  assert.deepEqual([1, 2, 7].map((count) => plural(count, "case")), ["1 case", "2 cases", "7 cases"]);
});

check("liste de un, deux ou trois éléments", () => {
  assert.deepEqual([["a"], ["a", "b"], ["a", "b", "c"]].map(listOf), ["a", "a et b", "a, b et c"]);
});

check("majuscule au début", () => {
  assert.equal(capitalize("le Mage de Bob"), "Le Mage de Bob");
});

console.log(`\n${passed} vérifications réussies.`);
