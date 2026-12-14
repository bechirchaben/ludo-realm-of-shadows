// Contrôle de la place des personnages sur le plateau, sans navigateur ni serveur.
//   node game/front/src/board/boardState.check.js

import assert from "node:assert/strict";
import { byArrival, markMovable, movePawns, pawnsAt, syncPawns } from "./boardState.js";

const CHARACTERS = ["horse", "knight", "mage", "thief"];

/** Joueur comme dans docs/api.md, avec la progression de ses 4 personnages. */
const player = (camp, ...progress) => ({
  camp,
  pawns: CHARACTERS.map((character, pawn) => ({ pawn, character, progress: progress[pawn] ?? null })),
});
const keys = (pawns) => pawns.map((pawn) => pawn.key).join(" ");
const placeOf = (pawns, key) => pawns.find((pawn) => pawn.key === key).place;

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

check("état du serveur : chaque personnage à sa place", () => {
  const pawns = syncPawns([], [player("red", 3), player("blue", 0)]);
  assert.equal(pawns.length, 8);
  assert.equal(placeOf(pawns, "red:0"), "circuit-3");
  assert.equal(placeOf(pawns, "red:1"), "base-red-1");
  assert.equal(placeOf(pawns, "blue:0"), "circuit-14");
});

check("sur une case : affichés par ordre d'arrivée, nommés toujours dans le même ordre", () => {
  let pawns = syncPawns([], [player("red", 4, 5, 2)]);
  pawns = movePawns(pawns, [{ campId: "red", pawn: 0, progress: 5 }]);
  pawns = movePawns(pawns, [{ campId: "red", pawn: 2, progress: 5 }]);
  const content = pawnsAt(pawns, "circuit-5");
  assert.equal(keys(content), "red:0 red:1 red:2");
  assert.equal(keys(byArrival(content)), "red:1 red:0 red:2");
});

check("rester sur sa case ne change pas l'ordre", () => {
  const players = [player("red", 5, 5)];
  const pawns = syncPawns(syncPawns([], players), players);
  assert.equal(keys(byArrival(pawnsAt(pawns, "circuit-5"))), "red:0 red:1");
});

check("plusieurs personnages dans la même demande : tous déplacés", () => {
  const before = syncPawns([], [player("red", 20), player("blue", 6, 6)]);
  const after = movePawns(before, [
    { campId: "blue", pawn: 0, progress: null },
    { campId: "blue", pawn: 1, progress: null },
  ]);
  assert.equal(placeOf(after, "blue:0"), "base-blue-0");
  assert.equal(placeOf(after, "blue:1"), "base-blue-1");
  assert.equal(keys(after.filter((pawn) => pawn.isMoving)), "blue:0 blue:1");
  assert.equal(placeOf(before, "blue:0"), "circuit-20", "la liste reçue n'est pas modifiée");
});

check("l'état du serveur arrête les déplacements", () => {
  const players = [player("red", 3)];
  const moved = movePawns(syncPawns([], players), [{ campId: "red", pawn: 0, progress: 4 }]);
  const pawns = syncPawns(moved, players);
  assert.equal(placeOf(pawns, "red:0"), "circuit-3");
  assert.ok(!pawns.some((pawn) => pawn.isMoving));
});

check("personnage inconnu : ignoré", () => {
  const pawns = syncPawns([], [player("red", 3)]);
  assert.deepEqual(movePawns(pawns, [{ campId: "pink", pawn: 0, progress: 4 }]), pawns);
  assert.deepEqual(movePawns([], [{ campId: "pink", pawn: 0, progress: 4 }]), []);
});

check("joueur parti : ses personnages disparaissent, les autres restent", () => {
  const pawns = syncPawns(syncPawns([], [player("red", 3), player("blue", 7)]), [player("blue", 7)]);
  assert.equal(pawns.length, 4);
  assert.ok(pawns.every((pawn) => pawn.campId === "blue"));
});

check("jouables : seulement ceux que l'on peut choisir", () => {
  const pawns = syncPawns([], [player("red", 3), player("blue", 7)]);
  const movable = markMovable(pawns, [{ campId: "red", pawn: 0 }]).filter((pawn) => pawn.movable);
  assert.equal(keys(movable), "red:0");
  assert.ok(markMovable(pawns, []).every((pawn) => pawn.movable === false));
});

console.log(`\n${passed} vérifications réussies.`);
