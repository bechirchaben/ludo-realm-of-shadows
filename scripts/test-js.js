// Lance toutes les vérifications JavaScript : le framework, puis les modules du
// jeu (*.check.js). Utilisé par `npm test`, et donc par la CI.

import { spawnSync } from "node:child_process";
import { readdirSync } from "node:fs";
import { join } from "node:path";

const gameChecks = readdirSync("game/front/src", { recursive: true })
  .filter((file) => file.endsWith(".check.js"))
  .sort()
  .map((file) => join("game/front/src", file));

const failed = ["framework-js/tests/runNode.js", ...gameChecks].filter((file) => {
  console.log(`\n— ${file}`);
  return spawnSync(process.execPath, [file], { stdio: "inherit" }).status !== 0;
});

if (failed.length > 0) {
  console.error(`\nEn échec : ${failed.join(", ")}`);
  process.exit(1);
}
console.log("\nToutes les vérifications JavaScript passent.");
