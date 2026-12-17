// Contrôle de la place des personnages sur le plateau, sans navigateur ni serveur.
//   node game/front/src/board/boardState.check.js

import assert from "node:assert/strict";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel, pawnLabel, stopLabel } from "./boardModel.js";
import { blockadeCamps, byArrival, markMovable, movePawns, pawnsAt, syncPawns } from "./boardState.js";

const CHARACTERS = ["horse", "knight", "mage", "thief"];
const N = null;

/** Joueur comme dans docs/api.md, avec la progression de ses 4 personnages. */
const player = (camp, ...progress) => ({
  camp,
  pawns: CHARACTERS.map((character, pawn) => ({ pawn, character, progress: progress[pawn] ?? null, shielded: false })),
});
/** Le même, avec des personnages protégés par un Mage (numéros). */
const shielding = (base, ...shielded) =>
  ({ ...base, pawns: base.pawns.map((pawn) => ({ ...pawn, shielded: shielded.includes(pawn.pawn) })) });
const keys = (pawns) => pawns.map((pawn) => pawn.key).join(" ");
const placeOf = (pawns, key) => pawns.find((pawn) => pawn.key === key).place;

const { stops } = buildBoardModel(buildBoardGeometry());
const stopAt = (place) => stops.find((stop) => stop.place === place);
/** Camps qui bloquent une case, et nom de cette case. */
const blockadeAt = (pawns, place) => blockadeCamps(stopAt(place), pawnsAt(pawns, place));
const labelAt = (pawns, place) => stopLabel(stopAt(place), pawnsAt(pawns, place));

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

check("blocage : deux personnages d'un même camp sur le circuit, étoile et départ compris", () => {
  // Rouge : cases 3, 9 (étoile) et 0 (son départ) ; bleu : case 14 + 3 = 17.
  for (const [progress, place] of [[3, "circuit-3"], [9, "circuit-9"], [0, "circuit-0"]]) {
    assert.deepEqual(blockadeAt(syncPawns([], [player("red", progress, progress)]), place), ["red"]);
  }
  const pawns = syncPawns([], [player("red", 17), player("blue", 3, null, 3)]);
  assert.deepEqual(blockadeAt(pawns, "circuit-17"), ["blue"], "un adversaire sur la case n'y change rien");
  assert.equal(labelAt(pawns, "circuit-17"),
    "Case 18, blocage du camp bleu, Cheval, camp rouge, Cheval, camp bleu, Mage, camp bleu");
});

check("pas de blocage : personnage seul, camps différents, écurie, couloir, arrivée", () => {
  const pawns = syncPawns([], [player("red", 17, 56, 56), player("blue", 3), player("green", 60, 60)]);
  for (const place of ["circuit-17", "circuit-5", "home-red-1", "home-green-5", "base-blue-1"]) {
    assert.deepEqual(blockadeAt(pawns, place), [], place);
    assert.ok(!labelAt(pawns, place).includes("blocage"), place);
  }
});

check("protection d'un Mage : dans le nom de la case et l'infobulle, suivie à chaque état", () => {
  // Rouge : Mage sur l'étoile (9), Voleur à côté (10), tous deux protégés.
  let pawns = syncPawns([], [shielding(player("red", N, N, 9, 10), 2, 3)]);
  assert.equal(labelAt(pawns, "circuit-9"), "Case 10, case sécurisée, Mage, camp rouge (protégé par un Mage)");
  assert.equal(labelAt(markMovable(pawns, [{ campId: "red", pawn: 3 }]), "circuit-10"),
    "Case 11, Voleur, camp rouge (protégé par un Mage, jouable)");
  assert.equal(pawnLabel(pawns.find((pawn) => pawn.key === "red:3")), "Voleur, camp rouge (protégé par un Mage)");
  // Le Mage part : plus de protection au prochain état du serveur.
  pawns = syncPawns(pawns, [player("red", N, N, 12, 10)]);
  assert.equal(labelAt(pawns, "circuit-10"), "Case 11, Voleur, camp rouge");
  assert.equal(pawns.some((pawn) => pawn.shielded), false);
});

check("blocage : se fait à l'arrivée, pas au passage, et se défait dès le départ", () => {
  const passing = movePawns(syncPawns([], [player("red", 4, 5)]), [{ campId: "red", pawn: 0, progress: 5 }]);
  assert.deepEqual(blockadeAt(passing, "circuit-5"), []);
  assert.deepEqual(blockadeAt(syncPawns(passing, [player("red", 5, 5)]), "circuit-5"), ["red"]);
  const leaving = movePawns(syncPawns([], [player("red", 5, 5)]), [{ campId: "red", pawn: 0, progress: 6 }]);
  assert.deepEqual(blockadeAt(leaving, "circuit-5"), []);
});

console.log(`\n${passed} vérifications réussies.`);
