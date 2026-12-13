// Contrôle de la géométrie du plateau, sans navigateur ni serveur.
// Lancement depuis la racine du projet :
//   node game/front/src/board/boardGeometry.check.js
// Affiche chaque vérification ; s'arrête avec un code d'erreur au premier échec.

import assert from "node:assert/strict";
import { buildBoardGeometry, rotateClockwise } from "./boardGeometry.js";
import {
  GRID_SIZE,
  CAMPS,
  CIRCUIT_LENGTH,
  CELLS_PER_CAMP,
  HOME_PATH_LENGTH,
  SAFE_OFFSETS,
  CHARACTERS,
} from "../config/constants.js";

const geometry = buildBoardGeometry();
const key = (cell) => `${cell.row},${cell.col}`;
const rowDistance = (a, b) => Math.abs(a.row - b.row);
const colDistance = (a, b) => Math.abs(a.col - b.col);
// Deux cases voisines ont un côté commun : un coin commun ne suffit pas.
const isNeighbour = (a, b) => rowDistance(a, b) + colDistance(a, b) === 1;
const isDiagonalStep = (a, b) => rowDistance(a, b) === 1 && colDistance(a, b) === 1;
const isInside = (cell, area) =>
  cell.row >= area.row && cell.row < area.row + area.size &&
  cell.col >= area.col && cell.col < area.col + area.size;

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const { circuit, camps, center, safeIndexes } = geometry;
const homeCells = camps.flatMap((camp) => camp.homePath);
const pathCells = [...circuit, ...homeCells];

check("cas d'exemple : rotation horaire de (6,1) donne (1,8)", () => {
  assert.deepEqual(rotateClockwise({ row: 6, col: 1 }, 1), { row: 1, col: 8 });
  assert.deepEqual(rotateClockwise({ row: 6, col: 1 }, CAMPS.length), { row: 6, col: 1 });
});

check(`le circuit a ${CIRCUIT_LENGTH} cases distinctes`, () => {
  assert.equal(circuit.length, CIRCUIT_LENGTH);
  assert.equal(new Set(circuit.map(key)).size, CIRCUIT_LENGTH);
});

check("chaque case touche la suivante et le circuit est fermé", () => {
  circuit.forEach((cell, index) => {
    const next = circuit[(index + 1) % CIRCUIT_LENGTH];
    assert.ok(isNeighbour(cell, next), `case ${index} ${key(cell)} -> ${key(next)}`);
  });
});

check("aucun passage en diagonale", () => {
  const diagonals = circuit.filter((cell, index) =>
    isDiagonalStep(cell, circuit[(index + 1) % CIRCUIT_LENGTH])
  );
  assert.equal(diagonals.length, 0);
});

check("cas d'exemple : les 4 cases d'angle, en (6,6), (6,8), (8,8) et (8,6), sont les 6es de chaque quart", () => {
  const corners = camps.map((camp) => key(circuit[camp.startIndex + 5]));
  assert.deepEqual(corners, ["6,6", "6,8", "8,8", "8,6"]);
});

check("cas d'exemple : le centre est la seule case (7,7), les couloirs finissent autour", () => {
  assert.deepEqual(center, { row: 7, col: 7, size: 1 });
  assert.deepEqual(camps.map((camp) => key(camp.homePath.at(-1))), ["7,6", "6,7", "7,8", "8,7"]);
});

check(`les ${CAMPS.length} cases de départ sont espacées de ${CELLS_PER_CAMP}`, () => {
  camps.forEach((camp, k) => assert.equal(camp.startIndex, k * CELLS_PER_CAMP));
});

check("cas d'exemple : départs rouge (6,1), bleu (1,8), vert (8,13), rose (13,6)", () => {
  const starts = camps.map((camp) => key(circuit[camp.startIndex]));
  assert.deepEqual(starts, ["6,1", "1,8", "8,13", "13,6"]);
});

check("chaque case de départ touche la base de son camp", () => {
  camps.forEach((camp) => {
    const start = circuit[camp.startIndex];
    const touches = [[-1, 0], [1, 0], [0, -1], [0, 1]].some(([dr, dc]) =>
      isInside({ row: start.row + dr, col: start.col + dc }, camp.base)
    );
    assert.ok(touches, `départ du camp ${camp.id}`);
  });
});

check("aucune case de chemin (circuit ou finition) dans une base ou au centre", () => {
  pathCells.forEach((cell) => {
    camps.forEach((camp) => assert.ok(!isInside(cell, camp.base), `${key(cell)} dans la base ${camp.id}`));
    assert.ok(!isInside(cell, center), `${key(cell)} au centre`);
  });
});

check(`chaque chemin de finition : ${HOME_PATH_LENGTH} cases en ligne droite, hors circuit`, () => {
  const circuitKeys = new Set(circuit.map(key));
  camps.forEach((camp) => {
    assert.equal(camp.homePath.length, HOME_PATH_LENGTH);
    camp.homePath.forEach((cell, step) => {
      assert.ok(!circuitKeys.has(key(cell)), `${key(cell)} est aussi sur le circuit`);
      if (step > 0) {
        assert.ok(isNeighbour(cell, camp.homePath[step - 1]));
      }
    });
  });
});

check("chaque chemin de finition part de la case d'entrée du camp et mène au centre", () => {
  camps.forEach((camp) => {
    const entry = circuit[camp.entryIndex];
    const [first, second] = camp.homePath;
    const last = camp.homePath[HOME_PATH_LENGTH - 1];
    // Même direction de l'entrée à la 1re case qu'entre la 1re et la 2e.
    assert.deepEqual(
      [first.row - entry.row, first.col - entry.col],
      [second.row - first.row, second.col - first.col],
      `entrée du camp ${camp.id}`
    );
    const nextAfterLast = { row: 2 * last.row - camp.homePath[HOME_PATH_LENGTH - 2].row,
      col: 2 * last.col - camp.homePath[HOME_PATH_LENGTH - 2].col };
    assert.ok(isInside(nextAfterLast, center), `arrivée du camp ${camp.id}`);
  });
});

check(`cases sécurisées : ${SAFE_OFFSETS.length} par camp, départs compris`, () => {
  assert.equal(new Set(safeIndexes).size, SAFE_OFFSETS.length * CAMPS.length);
  camps.forEach((camp) => assert.ok(safeIndexes.includes(camp.startIndex)));
});

check("cas d'exemple : la case d'index 9, en (2,6), est sécurisée", () => {
  assert.ok(safeIndexes.includes(9));
  assert.equal(key(circuit[9]), "2,6");
});

check(`les ${CHARACTERS.length} emplacements de chaque base sont dans la base, sans chevauchement`, () => {
  camps.forEach((camp) => {
    const covered = new Set();
    camp.slots.forEach((slot) => {
      for (let dr = 0; dr < slot.size; dr++) {
        for (let dc = 0; dc < slot.size; dc++) {
          const cell = { row: slot.row + dr, col: slot.col + dc };
          assert.ok(isInside(cell, camp.base));
          assert.ok(!covered.has(key(cell)));
          covered.add(key(cell));
        }
      }
    });
    assert.deepEqual(camp.slots.map((slot) => slot.characterId), CHARACTERS.map((c) => c.id));
  });
});

check(`les zones couvrent les ${GRID_SIZE * GRID_SIZE} cases de la grille, chacune une seule fois`, () => {
  const owners = new Map();
  const claim = (cell, owner) => {
    assert.ok(cell.row >= 0 && cell.row < GRID_SIZE && cell.col >= 0 && cell.col < GRID_SIZE);
    assert.ok(!owners.has(key(cell)), `${key(cell)} : ${owners.get(key(cell))} et ${owner}`);
    owners.set(key(cell), owner);
  };
  const claimArea = (area, owner) => {
    for (let dr = 0; dr < area.size; dr++) {
      for (let dc = 0; dc < area.size; dc++) claim({ row: area.row + dr, col: area.col + dc }, owner);
    }
  };
  circuit.forEach((cell) => claim(cell, "circuit"));
  homeCells.forEach((cell) => claim(cell, "finition"));
  camps.forEach((camp) => claimArea(camp.base, `base ${camp.id}`));
  claimArea(center, "centre");
  assert.equal(owners.size, GRID_SIZE * GRID_SIZE);
});

console.log(`\n${passed} vérifications réussies.`);
