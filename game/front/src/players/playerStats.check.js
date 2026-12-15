// Contrôle des comptes par joueur et des lectures de l'état.
//   node game/front/src/players/playerStats.check.js

import assert from "node:assert/strict";
import { countPawns, describeCounts, rankLabel } from "./playerStats.js";
import { canRoll, canStart, isHost, isMyTurn, playableMoves, ranking, winner } from "../game/gameState.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const pawns = (...values) => values.map((progress, pawn) => ({ pawn, progress }));

check("comptes : écurie, en chemin (circuit et couloir), arrivés ; toujours 4 au total", () => {
  assert.deepEqual(countPawns(pawns(null, null, null, null)), { stable: 4, path: 0, finished: 0 });
  assert.deepEqual(countPawns(pawns(12, null, 57, 60)), { stable: 1, path: 2, finished: 1 });
  assert.deepEqual(countPawns(pawns(0, 54, 55, 59)), { stable: 0, path: 4, finished: 0 });
  assert.deepEqual(countPawns(pawns(60, 60, 60, 60)), { stable: 0, path: 0, finished: 4 });
});

check("phrase des comptes et rangs", () => {
  assert.equal(describeCounts({ stable: 1, path: 2, finished: 1 }), "1 à l'écurie, 2 en chemin, 1 arrivé");
  assert.equal(describeCounts({ stable: 0, path: 2, finished: 2 }), "0 à l'écurie, 2 en chemin, 2 arrivés");
  assert.deepEqual([1, 2, 4].map(rankLabel), ["1er", "2e", "4e"]);
});

const turn = (playerId, step, moves = []) => ({ playerId, step, moves });

check("lancer ou jouer : seulement à mon tour et à la bonne étape", () => {
  assert.equal(canRoll({ you: 3, turn: turn(3, "roll") }), true);
  assert.equal(canRoll({ you: 3, turn: turn(4, "roll") }), false);
  assert.equal(canRoll({ you: 3, turn: turn(3, "move", [1]) }), false);
  assert.equal(canRoll({ you: 3, turn: null }), false);
  assert.equal(isMyTurn({ you: 3, turn: null }), false);
  const moves = [{ pawn: 0, to: 4 }, { pawn: 2, to: 0 }];
  assert.deepEqual(playableMoves({ you: 3, turn: turn(3, "move", moves) }), moves);
  assert.deepEqual(playableMoves({ you: 3, turn: turn(4, "move", moves) }), []);
});

check("lancer la partie : l'hôte seul, en salle d'attente, dès 2 joueurs", () => {
  const room = (count, more) => ({ status: "waiting", you: 1, hostId: 1, players: Array(count).fill({}), ...more });
  assert.deepEqual([1, 2, 3, 4].map((count) => canStart(room(count))), [false, true, true, true]);
  assert.equal(canStart(room(2, { you: 2 })), false);
  assert.equal(canStart(room(2, { status: "playing" })), false);
  assert.deepEqual([isHost(room(1)), isHost(room(2, { you: 2 }))], [true, false]);
});

check("classement et vainqueur", () => {
  const players = [{ id: 1, rank: 2 }, { id: 2, rank: null }, { id: 3, rank: 1 }, { id: 4, rank: null }];
  assert.deepEqual(ranking({ players }).map((player) => player.id), [3, 1]);
  assert.equal(winner({ players }).id, 3);
  assert.equal(winner({ players: [{ id: 1, rank: null }] }), null);
  // À deux : classement complet dès la première victoire.
  const two = [{ id: 1, seat: 1, rank: 2 }, { id: 2, seat: 3, rank: 1 }];
  assert.deepEqual(ranking({ players: two }).map((player) => player.id), [2, 1]);
});

console.log(`\n${passed} vérifications réussies.`);
