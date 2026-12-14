// Lance les tests dans la page et affiche le résultat, sans utiliser le
// framework : s'il est cassé, la page doit quand même pouvoir le dire.

import "./cases/index.js";
import "./browser/dom.test.js";
import "./browser/events.test.js";
import "./browser/routers.test.js";
import { runTests } from "./testTools.js";

const address = window.location.href;
const results = await runTests();
// Les tests des routeurs ont changé l'adresse : recharger doit relancer les tests.
window.history.replaceState({}, "", address);

const list = document.getElementById("results");
for (const { name, error } of results) {
  const line = document.createElement("li");
  line.textContent = `${error ? "✗ ÉCHEC" : "✓ réussi"} — ${name}`;
  if (error) {
    const detail = document.createElement("pre");
    detail.textContent = error.stack;
    line.append(detail);
  }
  list.append(line);
}
const failures = results.filter(({ error }) => error).length;
const summary = `${results.length - failures} réussies, ${failures} en échec.`;
document.getElementById("summary").textContent = summary;
document.title = `Tests : ${summary}`;
