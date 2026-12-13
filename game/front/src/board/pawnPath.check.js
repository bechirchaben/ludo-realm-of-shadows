// Contrôle de la conversion progression → case, sans navigateur ni serveur.
// Lancement depuis la racine du projet :
//   node game/front/src/board/pawnPath.check.js

import assert from "node:assert/strict";
import { buildBoardGeometry } from "./boardGeometry.js";
import { buildBoardModel } from "./boardModel.js";
import { homeNumber, placeOf, previewMove, progressSteps, zoneOf } from "./pawnPath.js";
import { CAMPS, CIRCUIT_LENGTH, DICE_FACES, FINISH_PROGRESS, HOME_FRONT, HOME_PATH_START } from "../config/constants.js";

const geometry = buildBoardGeometry();
const stops = new Map(buildBoardModel(geometry).stops.map((stop) => [stop.place, stop]));

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

/** Les 61 emplacements d'un camp, de 0 à 60. */
const journey = (campId) =>
  Array.from({ length: FINISH_PROGRESS + 1 }, (_, progress) => placeOf(campId, 0, progress));

check("bornes du contrat : couloir à partir de 55, arrivée à 60", () => {
  assert.equal(HOME_FRONT, 54);
  assert.equal(HOME_PATH_START, 55);
  assert.equal(FINISH_PROGRESS, 60);
});

check("les 61 positions des 4 camps existent sur le plateau et sont distinctes", () => {
  for (const camp of CAMPS) {
    const places = journey(camp.id);
    assert.equal(new Set(places).size, 61);
    places.forEach((place) => assert.ok(stops.has(place), `${camp.id} : ${place}`));
  }
});

check("position 0 = case de départ, 54 = dernière case avant le couloir", () => {
  geometry.camps.forEach((camp) => {
    assert.equal(placeOf(camp.id, 0, 0), `circuit-${camp.startIndex}`);
    assert.equal(placeOf(camp.id, 0, 54), `circuit-${camp.entryIndex}`);
  });
});

check("cas d'exemple : le circuit se referme (bleu 42 = case 0, rose 13 = case 55, rose 14 = case 0)", () => {
  assert.equal(placeOf("blue", 0, 41), "circuit-55");
  assert.equal(placeOf("blue", 0, 42), "circuit-0");
  assert.equal(placeOf("pink", 0, 13), "circuit-55");
  assert.equal(placeOf("pink", 0, 14), "circuit-0");
  assert.equal(placeOf("red", 0, 54), "circuit-54");
});

check("un camp parcourt 55 cases du circuit et évite seulement celle qui précède son départ", () => {
  geometry.camps.forEach((camp) => {
    const visited = new Set(journey(camp.id).filter((place) => place.startsWith("circuit-")));
    assert.equal(visited.size, CIRCUIT_LENGTH - 1);
    assert.ok(!visited.has(`circuit-${(camp.startIndex + CIRCUIT_LENGTH - 1) % CIRCUIT_LENGTH}`));
  });
});

check("chaque pas mène à une case voisine, sans diagonale, angles, couloir et arrivée compris", () => {
  for (const camp of CAMPS) {
    const places = journey(camp.id).map((place) => stops.get(place));
    for (let step = 1; step < places.length; step++) {
      const [from, to] = [places[step - 1], places[step]];
      const distance = Math.abs(from.row - to.row) + Math.abs(from.col - to.col);
      assert.equal(distance, 1, `${camp.id} ${step - 1} → ${step}`);
    }
  }
});

check("couloir du bon camp : cases 1 à 5 (55 à 59), puis l'arrivée (60) au bout, à côté du centre", () => {
  geometry.camps.forEach((camp) => {
    camp.homePath.forEach((cell, step) => {
      const stop = stops.get(placeOf(camp.id, 2, HOME_PATH_START + step));
      assert.deepEqual([stop.row, stop.col, stop.campId], [cell.row, cell.col, camp.id]);
    });
    const finish = stops.get(placeOf(camp.id, 2, FINISH_PROGRESS));
    assert.ok(finish.isFinish);
    assert.equal(Math.abs(finish.row - geometry.center.row) + Math.abs(finish.col - geometry.center.col), 1);
  });
});

check("numéros du couloir : 1 à 6, et le dé nécessaire dans le nom", () => {
  assert.deepEqual([55, 57, 59, 60].map(homeNumber), [1, 3, 5, 6]);
  geometry.camps.forEach((camp) => {
    const cells = camp.homePath.map((_, step) => stops.get(placeOf(camp.id, 0, HOME_PATH_START + step)));
    assert.deepEqual(cells.map((cell) => cell.number), [1, 2, 3, 4, 5, 6]);
  });
  assert.equal(stops.get("home-red-0").name, "Couloir du camp rouge, case 1 sur 6, à atteindre avec le nombre exact");
  assert.equal(stops.get("home-blue-2").name, "Couloir du camp bleu, case 3 sur 6, à atteindre avec un 3");
  assert.equal(stops.get("home-green-5").name, "Couloir du camp vert, case 6, arrivée dans la Zone de Victoire, à atteindre avec un 6");
});

check("tous les arrêts du clavier sont des cases ou des emplacements d'écurie ; le centre n'en est pas un", () => {
  assert.equal(stops.size, CIRCUIT_LENGTH + 4 * 6 + 16);
  const { center } = geometry;
  assert.ok([...stops.values()].every((stop) => stop.row !== center.row || stop.col !== center.col));
});

check("à l'écurie, chaque personnage a son propre emplacement", () => {
  const places = CAMPS.flatMap((camp) => [0, 1, 2, 3].map((pawn) => placeOf(camp.id, pawn, null)));
  assert.equal(new Set(places).size, 16);
  places.forEach((place) => assert.ok(stops.has(place)));
});

check("chemin d'animation, case par case", () => {
  assert.deepEqual(progressSteps(null, 0, false), [0]);
  assert.deepEqual(progressSteps(12, 16, false), [13, 14, 15, 16]);
  assert.deepEqual(progressSteps(51, 55, false), [52, 53, 54, 55]);
  assert.deepEqual(progressSteps(59, 60, false), [60]);
  assert.deepEqual(progressSteps(20, 4, false), [4], "déplacement inattendu : une seule étape");
});

check("le virage passe par la case d'angle : rouge de 4 à 6, en (6,5), (6,6) puis (5,6)", () => {
  const cells = [4, ...progressSteps(4, 6, false)].map((progress) => stops.get(placeOf("red", 0, progress)));
  assert.deepEqual(cells.map((cell) => [cell.row, cell.col]), [[6, 5], [6, 6], [5, 6]]);
});

check("recul : jusqu'à 54, puis en arrière jusqu'à la case finale", () => {
  assert.deepEqual(progressSteps(51, 52, true), [52, 53, 54, 53, 52]);
  assert.deepEqual(progressSteps(51, 51, true), [52, 53, 54, 53, 52, 51], "revient d'où il vient");
  assert.deepEqual(progressSteps(50, 52, true), [51, 52, 53, 54, 53, 52], "finit plus loin qu'au départ");
  assert.deepEqual(progressSteps(53, 49, true), [54, 53, 52, 51, 50, 49], "finit avant son départ");
  assert.deepEqual(progressSteps(54, 49, true), [53, 52, 51, 50, 49], "déjà devant : aucun pas en avant");
});

check("aperçu : sortie, puis chaque ligne du tableau du contrat (règle 3)", () => {
  const go = (to) => ({ to, bounced: false });
  const back = (to) => ({ to, bounced: true });
  const cases = [
    [null, 6, go(0)], [null, 5, null], [12, 4, go(16)],
    [51, 3, go(54)], [51, 4, go(55)], [51, 5, back(52)], [51, 6, back(51)],
    [50, 6, back(52)], [53, 6, back(49)], [53, 2, go(55)], [49, 6, go(55)],
    [54, 1, go(55)], [54, 2, back(52)], [54, 3, back(51)], [54, 4, back(50)], [54, 5, back(49)], [54, 6, back(48)],
  ];
  for (const [progress, face, expected] of cases) {
    assert.deepEqual(previewMove(progress, face), expected, `${progress} avec ${face}`);
  }
});

check("aperçu dans le couloir et à l'arrivée : une case à la fois, seulement avec le bon numéro", () => {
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
  assert.deepEqual([null, 0, 54, 55, 59, 60].map(zoneOf),
    ["stable", "path", "path", "path", "path", "finished"]);
});

console.log(`\n${passed} vérifications réussies.`);
