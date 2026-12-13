// Contrôle de la conversion progression → case, sans navigateur ni serveur.
// Lancement depuis la racine du projet :
//   node game/front/src/board/pawnPath.check.js

import assert from "node:assert/strict";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel } from "./boardModel.js";
import { FINISH_PLACE, placeOf, previewProgress, progressSteps, zoneOf } from "./pawnPath.js";
import { CAMPS, CIRCUIT_LENGTH, FINISH_PROGRESS, HOME_PATH_START } from "../config/constants.js";

const geometry = buildBoardGeometry();
const stops = new Map(buildBoardModel(geometry).stops.map((stop) => [stop.place, stop]));

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

/** Les 57 emplacements d'un camp, de 0 à 56. */
const journey = (campId) =>
  Array.from({ length: FINISH_PROGRESS + 1 }, (_, progress) => placeOf(campId, 0, progress));

check("bornes du contrat : couloir à partir de 51, arrivée à 56", () => {
  assert.equal(HOME_PATH_START, 51);
  assert.equal(FINISH_PROGRESS, 56);
});

check("les 57 positions des 4 camps existent sur le plateau et sont distinctes", () => {
  for (const camp of CAMPS) {
    const places = journey(camp.id);
    assert.equal(new Set(places).size, 57);
    places.forEach((place) => assert.ok(stops.has(place), `${camp.id} : ${place}`));
  }
});

check("position 0 = case de départ, 50 = dernière case avant le couloir", () => {
  geometry.camps.forEach((camp) => {
    assert.equal(placeOf(camp.id, 0, 0), `circuit-${camp.startIndex}`);
    assert.equal(placeOf(camp.id, 0, 50), `circuit-${camp.entryIndex}`);
  });
});

check("cas d'exemple : le circuit se referme (bleu 39 = case 0, rose 12 = case 51, rose 13 = case 0)", () => {
  assert.equal(placeOf("blue", 0, 38), "circuit-51");
  assert.equal(placeOf("blue", 0, 39), "circuit-0");
  assert.equal(placeOf("pink", 0, 12), "circuit-51");
  assert.equal(placeOf("pink", 0, 13), "circuit-0");
  assert.equal(placeOf("red", 0, 50), "circuit-50");
});

check("un camp parcourt 51 cases du circuit et évite seulement celle qui précède son départ", () => {
  geometry.camps.forEach((camp) => {
    const visited = new Set(journey(camp.id).filter((place) => place.startsWith("circuit-")));
    assert.equal(visited.size, CIRCUIT_LENGTH - 1);
    assert.ok(!visited.has(`circuit-${(camp.startIndex + CIRCUIT_LENGTH - 1) % CIRCUIT_LENGTH}`));
  });
});

check("chaque pas mène à une case voisine, couloir et centre compris", () => {
  for (const camp of CAMPS) {
    const places = journey(camp.id).map((place) => stops.get(place));
    for (let step = 1; step < places.length; step++) {
      const [from, to] = [places[step - 1], places[step]];
      // Distance entre la case de départ et la zone d'arrivée (1 ou 3 cases de côté).
      const gap = (a, start, size) => Math.max(start - a, a - (start + size - 1), 0);
      const distance = Math.max(gap(from.row, to.row, to.size), gap(from.col, to.col, to.size));
      assert.equal(distance, 1, `${camp.id} ${step - 1} → ${step}`);
    }
  }
});

check("couloir du bon camp (51 à 55), puis centre (56)", () => {
  geometry.camps.forEach((camp) => {
    camp.homePath.forEach((cell, step) => {
      const stop = stops.get(placeOf(camp.id, 2, HOME_PATH_START + step));
      assert.deepEqual([stop.row, stop.col, stop.campId], [cell.row, cell.col, camp.id]);
    });
    assert.equal(placeOf(camp.id, 2, FINISH_PROGRESS), FINISH_PLACE);
  });
});

check("à l'écurie, chaque personnage a son propre emplacement", () => {
  const places = CAMPS.flatMap((camp) => [0, 1, 2, 3].map((pawn) => placeOf(camp.id, pawn, null)));
  assert.equal(new Set(places).size, 16);
  places.forEach((place) => assert.ok(stops.has(place)));
});

check("chemin d'animation, case par case", () => {
  assert.deepEqual(progressSteps(null, 0), [0]);
  assert.deepEqual(progressSteps(12, 16), [13, 14, 15, 16]);
  assert.deepEqual(progressSteps(49, 53), [50, 51, 52, 53]);
  assert.deepEqual(progressSteps(55, 56), [56]);
  assert.deepEqual(progressSteps(20, 4), [4], "déplacement inattendu : une seule étape");
});

check("aperçu de l'arrivée et zones", () => {
  assert.equal(previewProgress(null, 6), 0);
  assert.equal(previewProgress(12, 4), 16);
  assert.equal(previewProgress(54, 2), 56);
  assert.deepEqual([null, 0, 50, 51, 55, 56].map(zoneOf),
    ["stable", "path", "path", "path", "path", "finished"]);
});

console.log(`\n${passed} vérifications réussies.`);
