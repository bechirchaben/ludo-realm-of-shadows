// Lance les tests sans navigateur : node framework-js/tests/runNode.js
// Code de sortie 1 si une vérification échoue.

import { installFakeDom } from "./fakeDom.js";
import { runTests } from "./testTools.js";

installFakeDom();
await import("./cases/index.js");
await import("./node/http.test.js");

const results = await runTests();
for (const { name, error } of results) {
  console.log(`${error ? "ÉCHEC" : "ok   "} ${name}`);
  if (error) console.log(`      ${error.stack}`);
}
const failures = results.filter(({ error }) => error).length;
console.log(`\n${results.length - failures} réussies, ${failures} en échec.`);
process.exit(failures > 0 ? 1 : 0);
