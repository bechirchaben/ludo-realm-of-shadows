// Contrôle de la conversion progression → case, sans navigateur ni serveur.
// Lancement depuis la racine du projet :
//   node game/front/src/board/pawnPath.check.js

import assert from "node:assert/strict";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel } from "./boardModel.js";
import { FINISH_PLACE, homeNumber, placeOf, previewMove, progressSteps, zoneOf } from "./pawnPath.js";
import { CAMPS, CIRCUIT_LENGTH, DICE_FACES, FINISH_PROGRESS, HOME_FRONT, HOME_PATH_START } from "../config/constants.js";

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
  assert.equal(HOME_FRONT, 50);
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

check("numéros du couloir : 1 à 5, puis 6 au centre, et le dé nécessaire dans le nom", () => {
  assert.deepEqual([51, 53, 55, 56].map(homeNumber), [1, 3, 5, 6]);
  geometry.camps.forEach((camp) => {
    const cells = camp.homePath.map((_, step) => stops.get(placeOf(camp.id, 0, HOME_PATH_START + step)));
    assert.deepEqual(cells.map((cell) => cell.number), [1, 2, 3, 4, 5]);
  });
  assert.equal(stops.get("home-red-0").name, "Couloir du camp rouge, case 1 sur 5, à atteindre avec le nombre exact");
  assert.equal(stops.get("home-blue-2").name, "Couloir du camp bleu, case 3 sur 5, à atteindre avec un 3");
  assert.equal(stops.get(FINISH_PLACE).name, "Zone de Victoire, à atteindre avec un 6");
});

check("à l'écurie, chaque personnage a son propre emplacement", () => {
  const places = CAMPS.flatMap((camp) => [0, 1, 2, 3].map((pawn) => placeOf(camp.id, pawn, null)));
  assert.equal(new Set(places).size, 16);
  places.forEach((place) => assert.ok(stops.has(place)));
});

check("chemin d'animation, case par case", () => {
  assert.deepEqual(progressSteps(null, 0, false), [0]);
  assert.deepEqual(progressSteps(12, 16, false), [13, 14, 15, 16]);
  assert.deepEqual(progressSteps(47, 51, false), [48, 49, 50, 51]);
  assert.deepEqual(progressSteps(55, 56, false), [56]);
  assert.deepEqual(progressSteps(20, 4, false), [4], "déplacement inattendu : une seule étape");
});

check("recul : jusqu'à 50, puis en arrière jusqu'à la case finale", () => {
  assert.deepEqual(progressSteps(47, 48, true), [48, 49, 50, 49, 48]);
  assert.deepEqual(progressSteps(47, 47, true), [48, 49, 50, 49, 48, 47], "revient d'où il vient");
  assert.deepEqual(progressSteps(46, 48, true), [47, 48, 49, 50, 49, 48], "finit plus loin qu'au départ");
  assert.deepEqual(progressSteps(49, 45, true), [50, 49, 48, 47, 46, 45], "finit avant son départ");
  assert.deepEqual(progressSteps(50, 45, true), [49, 48, 47, 46, 45], "déjà devant : aucun pas en avant");
});

check("aperçu : sortie, puis chaque ligne du tableau du contrat (règle 3)", () => {
  const go = (to) => ({ to, bounced: false });
  const back = (to) => ({ to, bounced: true });
  const cases = [
    [null, 6, go(0)], [null, 5, null], [12, 4, go(16)],
    [47, 3, go(50)], [47, 4, go(51)], [47, 5, back(48)], [47, 6, back(47)],
    [46, 6, back(48)], [49, 6, back(45)], [49, 2, go(51)], [45, 6, go(51)],
    [50, 1, go(51)], [50, 2, back(48)], [50, 3, back(47)], [50, 4, back(46)], [50, 5, back(45)], [50, 6, back(44)],
  ];
  for (const [progress, face, expected] of cases) {
    assert.deepEqual(previewMove(progress, face), expected, `${progress} avec ${face}`);
  }
});

check("aperçu dans le couloir et au centre : une case à la fois, seulement avec le bon numéro", () => {
  for (let progress = HOME_PATH_START; progress <= FINISH_PROGRESS; progress++) {
    for (let face = 1; face <= DICE_FACES; face++) {
      const canMove = progress + 1 === HOME_FRONT + face;
      assert.deepEqual(previewMove(progress, face), canMove ? { to: progress + 1, bounced: false } : null,
        `${progress} avec ${face}`);
    }
  }
});

check("un déplacement compte autant de pas que le dé, recul compris", () => {
  for (let progress = 0; progress <= HOME_FRONT; progress++) {
    for (let face = 1; face <= DICE_FACES; face++) {
      const { to, bounced } = previewMove(progress, face);
      const steps = progressSteps(progress, to, bounced);
      assert.equal(steps.length, face);
      assert.equal(steps.at(-1), to);
    }
  }
});

check("zones", () => {
  assert.deepEqual([null, 0, 50, 51, 55, 56].map(zoneOf),
    ["stable", "path", "path", "path", "path", "finished"]);
});

console.log(`\n${passed} vérifications réussies.`);
