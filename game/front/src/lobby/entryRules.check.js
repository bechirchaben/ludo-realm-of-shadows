// Contrôle de la saisie du pseudo et du code.
//   node game/front/src/lobby/entryRules.check.js

import assert from "node:assert/strict";
import { cleanCode, cleanName, codeError, codeFromUrl, inviteLink, nameError } from "./entryRules.js";

for (const name of ["Al", "Alice", "Élodie Ô", "🐴🐴", "x".repeat(20)]) assert.equal(nameError(name), null, name);
for (const name of ["", "A", "x".repeat(21), "a\u0007b"]) assert.ok(nameError(name), JSON.stringify(name));
assert.equal(cleanName("  Alice  "), "Alice");
assert.equal(cleanName(" E\u0301lodie "), "\u00c9lodie", "accent combinant réuni à sa lettre");
console.log("OK  pseudo : 2 à 20 caractères, espaces autour retirés, pas de caractère de contrôle");

assert.equal(cleanCode(" k7m 2qx "), "K7M2QX");
assert.equal(codeError("K7M2QX"), null);
for (const code of ["", "K7M2Q", "K7M2QXX", "K7M2Q0", "K7M2QI", "K7M2Q-"]) assert.ok(codeError(code), code);
console.log("OK  code : 6 caractères autorisés, minuscules acceptées");

const link = inviteLink("http://localhost:8080/game/front/?autre=1#x", "K7M2QX");
assert.equal(link, "http://localhost:8080/game/front/?code=K7M2QX");
assert.equal(codeFromUrl(link), "K7M2QX");
assert.equal(codeFromUrl("http://localhost/?code=k7m2qx"), "K7M2QX");
assert.equal(codeFromUrl("http://localhost/"), "");
console.log("OK  lien d'invitation, dans les deux sens");

console.log("\n3 vérifications réussies.");
