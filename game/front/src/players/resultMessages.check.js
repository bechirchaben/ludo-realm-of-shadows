// Contrôle des phrases du bandeau du résultat, sans navigateur ni serveur.
//   node game/front/src/players/resultMessages.check.js

import assert from "node:assert/strict";
import { rankingText, rematchLabel, resultText, resultTitle } from "./resultMessages.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const player = (id, name, rank, progress, left = false) => ({
  id, name, rank, left, pawns: [0, 1, 2, 3].map((pawn) => ({ pawn, progress })),
});
const game = (status, ...players) => ({ status, you: 1, players });

check("titre : seulement quand il y a un premier, même si un joueur parti est classé", () => {
  assert.equal(resultTitle(game("playing", player(1, "Alice", null, 3), player(2, "Bob", 3, null, true), player(3, "Chloé", null, 4))), null);
  assert.equal(resultTitle(game("finished", player(1, "Alice", 1, 60), player(2, "Bob", 2, 3))), "Vous avez gagné !");
  assert.equal(resultTitle(game("playing", player(1, "Alice", null, 3), player(2, "Bob", 1, 60), player(3, "Chloé", null, 4))), "Bob a gagné !");
});

check("texte : partie qui continue, finie, gagnée par un ou deux départs", () => {
  const ending = "La partie est terminée. Classement :";
  assert.equal(resultText(game("playing", player(1, "Alice", 1, 60), player(2, "Bob", null, 3), player(3, "Chloé", null, 4))),
    "La partie continue pour les places suivantes.");
  assert.equal(resultText(game("finished", player(1, "Alice", 1, 60), player(2, "Bob", 2, 3))), ending);
  assert.equal(resultText(game("finished", player(1, "Alice", 1, 12), player(2, "Bob", 2, null, true))),
    `Bob a quitté la partie. ${ending}`);
  assert.equal(resultText(game("finished", player(1, "Alice", 1, 12), player(2, "Bob", 3, null, true), player(3, "Chloé", 2, null, true))),
    `Bob et Chloé ont quitté la partie. ${ending}`);
  // Parti après une fin normale : cela n'a pas décidé de la victoire.
  assert.equal(resultText(game("finished", player(1, "Alice", 1, 60), player(2, "Bob", 2, 3, true))), ending);
});

check("classement : soi, les autres, les joueurs partis", () => {
  assert.equal(rankingText(player(1, "Alice", 1, 60), true), "1er : Alice (vous)");
  assert.equal(rankingText(player(2, "Bob", 2, 60), false), "2e : Bob");
  assert.equal(rankingText(player(2, "Bob", 3, null, true), false), "3e : Bob (a quitté la partie)");
});

check("bouton : relancer, puis rejoindre", () => {
  assert.equal(rematchLabel({ rematch: false }), "Relancer la partie");
  assert.equal(rematchLabel({ rematch: true }), "Rejoindre la nouvelle partie");
});

console.log(`\n${passed} vérifications réussies.`);
