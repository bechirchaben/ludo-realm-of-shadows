// Contrôle du calcul du temps restant.
//   node game/front/src/turn/countdown.check.js

import assert from "node:assert/strict";
import { isLow, lowTimeText, remainingAt, remainingRatio, secondsLeft } from "./countdown.js";

const start = { remainingMs: 48200, receivedAt: 1000 };

assert.equal(remainingAt(start, 1000), 48200);
assert.equal(remainingAt(start, 11000), 38200);
assert.equal(remainingAt(start, 999999), 0, "jamais négatif");
console.log("OK  le temps défile depuis la réponse du serveur, jamais sous 0");

assert.deepEqual([60000, 48200, 1, 0].map(secondsLeft), [60, 49, 1, 0]);
assert.deepEqual([10001, 10000, 0].map(isLow), [false, true, true]);
assert.deepEqual([remainingRatio(30000, 60000), remainingRatio(61000, 60000), remainingRatio(0, 60000)], [0.5, 1, 0]);
console.log("OK  secondes, seuil « bientôt fini » et part restante");

assert.equal(lowTimeText(1), "Plus que 1 seconde.");
assert.equal(lowTimeText(5), "Plus que 5 secondes.");
console.log("OK  alerte de fin de tour, au singulier comme au pluriel");

console.log("\n3 vérifications réussies.");
