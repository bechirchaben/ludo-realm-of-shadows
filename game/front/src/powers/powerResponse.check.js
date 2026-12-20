// Contrôle de la lecture des pouvoirs (docs/api.md : `turn.powers`, `powerUsed`),
// sans navigateur ni serveur. Lancement depuis la racine du projet :
//   node game/front/src/powers/powerResponse.check.js

import assert from "node:assert/strict";
import { readEvents, readGame } from "../api/responses.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const CHARACTER_IDS = ["horse", "knight", "mage", "thief"];
const player = (id, seat, camp, progress, shielded = [false, false, false, false]) => ({
  id, seat, camp, name: `Joueur ${seat}`, rank: null, left: false, handCount: 0, cursed: false, skipNext: false,
  pawns: progress.map((value, pawn) => ({ pawn, character: CHARACTER_IDS[pawn], progress: value, shielded: shielded[pawn], hidden: false, cooldown: 0 })),
});

// Exemple du contrat : `turn.powers` de la section « Synchronisation ».
const powers = [
  { power: "shieldBash", pawn: 1, targets: [
    { playerId: 5, pawn: 2, to: 13, targetTo: 9, captured: [{ playerId: 7, pawn: 0 }], resisted: [] },
  ] },
  { power: "swap", pawn: 2, targets: [
    { playerId: 5, pawn: 0, to: 26, targetTo: 18, captured: [], resisted: [] },
  ] },
];
const game = {
  id: 12, code: "K7M2QX", status: "playing", version: 41, you: 3, hostId: 3, rematch: false,
  players: [
    player(3, 1, "red", [null, 13, 20, null], [false, false, true, false]),
    player(7, 2, "blue", [null, null, null, null]),
    player(5, 3, "green", [50, null, 40, null]),
  ],
  turn: {
    playerId: 3, step: "roll", face: null, sixesInARow: 0, moves: [], powerUsed: false, powers,
    cardPlayed: false, cards: [], loadedFace: null, bonus: false, sprintPending: false,
    stealChoice: null, remainingMs: 48200, durationMs: 60000,
  },
  lastRoll: null,
  hand: [],
  traps: [],
  deck: { remaining: 5, discarded: 0 },
  clock: { phase: "day", round: 1, roundsLeft: 5 },
};
const change = (edit) => {
  const copy = structuredClone(game);
  edit(copy);
  return copy;
};

check("l'exemple du contrat est lu tel quel, protection comprise", () => {
  assert.deepEqual(readGame(game), game);
  assert.equal(readGame(game).players[0].pawns[2].shielded, true);
});

check("pouvoir déjà utilisé, ou étape du déplacement : aucun pouvoir, c'est permis", () => {
  const used = change((g) => { g.turn.powerUsed = true; g.turn.powers = []; });
  assert.deepEqual(readGame(used), used);
  const moving = change((g) => {
    Object.assign(g.turn, { step: "move", face: 3, powers: [] });
    g.turn.moves = [{ pawn: 0, to: 8, bounced: false, trot: false, shadow: false, jump: true, captured: [] }];
  });
  assert.deepEqual(readGame(moving), moving);
});

check("pouvoir inconnu (prévu avec les cartes) : laissé de côté, les autres restent", () => {
  const theft = change((g) => { g.turn.powers.push({ power: "pickpocket", pawn: 3, targets: [{ playerId: 5 }] }); });
  assert.deepEqual(readGame(theft).turn.powers, powers);
  const onlyUnknown = change((g) => { g.turn.powers = [{ power: "pickpocket", pawn: 3, cards: 2 }]; });
  assert.deepEqual(readGame(onlyUnknown).turn.powers, []);
});

check("champs inconnus d'un pouvoir ou d'une cible : ignorés", () => {
  const extended = change((g) => {
    g.turn.powers[0].range = 1;
    g.turn.powers[0].targets[0].distance = 1;
  });
  assert.deepEqual(readGame(extended), game);
});

check("pouvoirs hors contrat : la réponse est refusée", () => {
  const broken = [
    change((g) => { delete g.turn.powers; }),
    change((g) => { g.turn.powers = {}; }),
    change((g) => { delete g.turn.powerUsed; }),
    change((g) => { g.turn.powerUsed = "non"; }),
    change((g) => { g.turn.powerUsed = true; }), // pouvoirs proposés alors qu'il est pris
    change((g) => { Object.assign(g.turn, { step: "move", face: 3 }); }), // proposés pendant move
    change((g) => { g.turn.powers.push(null); }),
    change((g) => { g.turn.powers.push({ pawn: 3, targets: [] }); }),
    change((g) => { g.turn.powers[1].pawn = 1; }), // deux fois le même personnage
    change((g) => { g.turn.powers[0].pawn = 4; }),
    change((g) => { g.turn.powers[0].targets = []; }),
    change((g) => { delete g.turn.powers[0].targets; }),
    change((g) => { g.turn.powers[0].targets.push(g.turn.powers[0].targets[0]); }), // cible en double
    change((g) => { g.turn.powers[0].targets[0].playerId = 99; }), // joueur inconnu
    change((g) => { g.turn.powers[0].targets[0].pawn = "2"; }),
    change((g) => { g.turn.powers[0].targets[0].to = 55; }), // hors du circuit
    change((g) => { g.turn.powers[0].targets[0].targetTo = -1; }),
    change((g) => { g.turn.powers[0].targets[0].targetTo = null; }),
    change((g) => { delete g.turn.powers[0].targets[0].captured; }),
    change((g) => { g.turn.powers[0].targets[0].resisted = [{ playerId: 5 }]; }),
  ];
  broken.forEach((value, index) => assert.throws(() => readGame(value), `cas ${index}`));
});

const bash = {
  type: "powerUsed", version: 42, playerId: 3, power: "shieldBash", pawn: 1, target: { playerId: 5, pawn: 2 },
  from: 13, to: 13, targetFrom: 12, targetTo: 9, captured: [{ playerId: 7, pawn: 0 }], resisted: [],
};
// Lu : `stolen` vaut null pour tout autre pouvoir que le Vol à la tire.
const read = (event) => ({ ...event, stolen: null });

check("événement powerUsed : lu, champs inconnus ignorés", () => {
  const swap = { ...bash, power: "swap", pawn: 2, target: { playerId: 5, pawn: 0 }, from: 20, to: 26,
    targetFrom: 12, targetTo: 18, captured: [] };
  assert.deepEqual(readEvents([bash, swap]), [read(bash), read(swap)]);
  const extended = { ...bash, label: "x", target: { ...bash.target, name: "Bob" } };
  assert.deepEqual(readEvents([extended]), [read(bash)]);
});

check("Vol à la tire : carte volée pour le voleur et le volé, null pour les autres", () => {
  const steal = { ...bash, power: "steal", pawn: 3, from: 20, to: 20, targetFrom: 12, targetTo: 12, captured: [] };
  assert.deepEqual(readEvents([{ ...steal, stolen: "loadedDice" }]), [{ ...steal, stolen: "loadedDice" }]);
  assert.deepEqual(readEvents([{ ...steal, stolen: null }]), [{ ...steal, stolen: null }]);
  assert.deepEqual(readEvents([{ ...steal, stolen: "" }, { ...steal, stolen: 3 }, { ...bash, stolen: "loadedDice" }]), []);
});

check("événement powerUsed mal formé ou pouvoir inconnu : laissé de côté", () => {
  const { target, ...noTarget } = bash;
  assert.deepEqual(readEvents([
    { ...bash, power: "pickpocket" },
    { ...bash, power: undefined },
    noTarget,
    { ...bash, target: { playerId: 5 } },
    { ...bash, target: null },
    { ...bash, pawn: 4 },
    { ...bash, targetTo: 55 },
    { ...bash, from: null },
    { ...bash, captured: null },
    { ...bash, resisted: [3] },
    bash,
  ]), [read(bash)]);
});

console.log(`\n${passed} vérifications réussies.`);
