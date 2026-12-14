// Contrôle du déplacement aux flèches sur le plateau, sans navigateur ni serveur.
//   node game/front/src/board/boardNavigation.check.js

import assert from "node:assert/strict";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel } from "./boardModel.js";
import { createStopGrid, isArrow, nextStop } from "./boardNavigation.js";

const ARROWS = ["ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight"];
const { stops } = buildBoardModel(buildBoardGeometry());
const grid = createStopGrid(stops);
const stopAt = (place) => stops.find((stop) => stop.place === place);
const next = (place, key) => nextStop(grid, stopAt(place), key)?.place ?? null;

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

check("seules les quatre flèches sont des flèches", () => {
  assert.ok(ARROWS.every(isArrow));
  assert.ok(!["Enter", " ", "Tab", "Escape", "toString"].some(isArrow));
});

check("une case voisine, et rien au-delà du bord", () => {
  // Case 1 du circuit : ligne 6, colonne 1 ; la case 2 est à sa droite.
  assert.equal(next("circuit-0", "ArrowRight"), "circuit-1");
  assert.equal(next("circuit-1", "ArrowLeft"), "circuit-0");
  const top = stops.find((stop) => stop.row === 0);
  assert.equal(nextStop(grid, top, "ArrowUp"), null);
});

check("le centre, sans arrêt, est sauté", () => {
  assert.equal(next("home-red-5", "ArrowRight"), "home-green-5");
  assert.equal(next("home-green-5", "ArrowLeft"), "home-red-5");
  assert.equal(next("home-blue-5", "ArrowDown"), "home-pink-5");
  assert.equal(next("home-pink-5", "ArrowUp"), "home-blue-5");
});

check("un emplacement d'écurie, large de deux cases, se traverse en un pas", () => {
  assert.equal(next("base-red-0", "ArrowRight"), "base-red-1");
  assert.equal(next("base-red-0", "ArrowDown"), "base-red-2");
  assert.equal(next("base-red-3", "ArrowLeft"), "base-red-2");
  assert.equal(next("base-red-3", "ArrowUp"), "base-red-1");
});

check("les flèches mènent à tous les arrêts, depuis n'importe lequel", () => {
  for (const start of stops) {
    const seen = new Set([start]);
    for (const stop of seen) {
      ARROWS.map((key) => nextStop(grid, stop, key)).filter(Boolean).forEach((found) => seen.add(found));
    }
    assert.equal(seen.size, stops.length, start.place);
  }
});

console.log(`\n${passed} vérifications réussies.`);
