// Contrôle de la lecture des cartes (docs/api.md, « Cartes Jour » : `hand`, `deck`,
// `handCount`, `cursed`, champs de cartes de `turn`, événements de cartes), sans
// navigateur ni serveur. Lancement depuis la racine du projet :
//   node game/front/src/cards/cardResponse.check.js

import assert from "node:assert/strict";
import { readEvents, readGame } from "../api/responses.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const CHARACTER_IDS = ["horse", "knight", "mage", "thief"];
const player = (id, seat, camp, progress, handCount) => ({
  id, seat, camp, name: `Joueur ${seat}`, rank: null, left: false, handCount, cursed: false, skipNext: false,
  pawns: progress.map((value, pawn) => ({ pawn, character: CHARACTER_IDS[pawn], progress: value, shielded: false, hidden: false, cooldown: 0 })),
});

// Exemple du contrat : `turn.cards` de la section « Cartes Jour ».
const cards = [
  { card: "loadedDice", faces: [1, 2, 3, 4, 5, 6] },
  { card: "doubleSprint" },
  { card: "cursedRoll", targets: [{ playerId: 5 }, { playerId: 7 }] },
  { card: "forcePush", targets: [{ playerId: 5, pawn: 2, targetTo: 16, captured: [], resisted: [] }] },
];
const game = {
  id: 12, code: "K7M2QX", status: "playing", version: 41, you: 3, hostId: 3, rematch: false,
  players: [
    player(3, 1, "red", [null, 13, 20, null], 4),
    { ...player(7, 2, "blue", [null, null, null, null], 1), cursed: true },
    player(5, 3, "green", [50, null, 18, null], 2),
  ],
  turn: {
    playerId: 3, step: "roll", face: null, sixesInARow: 0, moves: [], powerUsed: false, powers: [],
    cardPlayed: false, cards, loadedFace: null, bonus: false, sprintPending: false,
    stealChoice: null, remainingMs: 48200, durationMs: 60000,
  },
  lastRoll: null,
  hand: ["loadedDice", "doubleSprint", "cursedRoll", "forcePush"],
  traps: [],
  deck: { remaining: 0, discarded: 4 },
  clock: { phase: "night", round: 6, roundsLeft: 2 },
};
const change = (edit) => {
  const copy = structuredClone(game);
  edit(copy);
  return copy;
};

check("l'exemple du contrat est lu tel quel : main, paquet, cartes jouables", () => {
  assert.deepEqual(readGame(game), game);
});

check("effets en cours et cartes déjà jouées : lus", () => {
  const played = change((g) => {
    Object.assign(g.turn, { cardPlayed: true, cards: [], loadedFace: 6, bonus: true, sprintPending: true });
  });
  assert.deepEqual(readGame(played), played);
  // Au tour d'un autre : aucune carte jouable pour moi, ma main reste.
  const other = change((g) => { Object.assign(g.turn, { playerId: 5, cards: [] }); });
  assert.deepEqual(readGame(other).hand, game.hand);
});

check("carte inconnue (prévue avec les pièges) : laissée de côté, les autres restent", () => {
  const trap = change((g) => { g.turn.cards.push({ card: "trap", targets: 3 }); });
  assert.deepEqual(readGame(trap).turn.cards, cards);
  // La main la garde : c'est la vérité du serveur.
  const inHand = change((g) => { g.hand[3] = "trap"; g.turn.cards.pop(); });
  assert.equal(readGame(inHand).hand[3], "trap");
});

check("champs inconnus d'une carte ou d'une cible : ignorés", () => {
  const extended = change((g) => {
    g.turn.cards[0].label = "x";
    g.turn.cards[2].targets[0].name = "Bob";
    g.turn.cards[3].targets[0].to = 12;
  });
  assert.deepEqual(readGame(extended), game);
});

check("cartes hors contrat : la réponse est refusée", () => {
  const broken = [
    change((g) => { g.turn.cards.push(null); }),
    change((g) => { g.turn.cards.push({ faces: [1] }); }),
    change((g) => { g.turn.cards.push(g.turn.cards[1]); }), // deux fois la même sorte
    change((g) => { g.hand[1] = "loadedDice"; }), // Sprint double proposé, absent de la main
    change((g) => { g.turn.cardPlayed = true; }), // proposées alors qu'une carte est jouée
    change((g) => { g.turn.playerId = 5; }), // proposées au tour d'un autre
    change((g) => { Object.assign(g.turn, { step: "move", face: 3 }); }),
    change((g) => { g.turn.cards[0].faces = []; }),
    change((g) => { g.turn.cards[0].faces = [0]; }),
    change((g) => { g.turn.cards[0].faces = [2, 2]; }),
    change((g) => { delete g.turn.cards[0].faces; }),
    change((g) => { g.turn.cards[2].targets = []; }),
    change((g) => { g.turn.cards[2].targets = [{ playerId: 99 }]; }),
    change((g) => { g.turn.cards[2].targets.push({ playerId: 5 }); }),
    change((g) => { g.turn.cards[3].targets[0].targetTo = 55; }),
    change((g) => { g.turn.cards[3].targets[0].pawn = 4; }),
    change((g) => { delete g.turn.cards[3].targets[0].captured; }),
    change((g) => { g.turn.cards[3].targets[0].resisted = [{ playerId: 5 }]; }),
    change((g) => { g.turn.loadedFace = 0; }),
    change((g) => { g.turn.sprintPending = "non"; }),
    change((g) => { g.hand.push("loadedDice"); }), // 5 cartes
    change((g) => { g.players[0].handCount = 5; }),
    change((g) => { g.players[1].cursed = null; }),
    change((g) => { g.deck = { remaining: 1.5, discarded: 0 }; }),
    change((g) => { g.deck = null; }), // partie en cours sans paquet
  ];
  broken.forEach((value, index) => assert.throws(() => readGame(value), `cas ${index}`));
});

const drawn = { type: "cardDrawn", version: 42, playerId: 3, count: 2, cards: ["loadedDice", "forcePush"], reason: "start" };
const pushed = {
  type: "cardPlayed", version: 43, playerId: 3, card: "forcePush", target: { playerId: 5, pawn: 2 },
  targetFrom: 18, targetTo: 16, captured: [{ playerId: 7, pawn: 0 }], resisted: [],
};

check("événements de cartes : les 4 types du contrat sont lus", () => {
  const events = [
    drawn,
    { ...drawn, playerId: 5, count: 1, cards: null, reason: "turn" },
    { type: "cardPlayed", version: 43, playerId: 3, card: "loadedDice", face: 6 },
    { type: "cardPlayed", version: 43, playerId: 3, card: "doubleSprint" },
    { type: "cardPlayed", version: 43, playerId: 3, card: "cursedRoll", target: { playerId: 5 } },
    pushed,
    { type: "deckShuffled", version: 44, playerId: 5, count: 7 },
    { type: "bonusTurn", version: 45, playerId: 3 },
  ];
  assert.deepEqual(readEvents(events), events);
  // Champs en trop : ignorés.
  assert.deepEqual(readEvents([{ ...pushed, face: 3, target: { ...pushed.target, name: "Bob" } }]), [pushed]);
});

check("événements de cartes mal formés ou carte inconnue : laissés de côté", () => {
  assert.deepEqual(readEvents([
    { ...drawn, count: 0 },
    { ...drawn, cards: ["loadedDice"] }, // pas autant que count
    { ...drawn, cards: "loadedDice" },
    { ...drawn, reason: 3 },
    { type: "cardPlayed", version: 43, playerId: 3, card: "trap" },
    { type: "cardPlayed", version: 43, playerId: 3, card: "loadedDice", face: 7 },
    { type: "cardPlayed", version: 43, playerId: 3, card: "cursedRoll", target: null },
    { ...pushed, targetTo: null },
    { ...pushed, captured: [3] },
    { ...pushed, target: { playerId: 5 } },
    { type: "deckShuffled", version: 44, playerId: 5, count: 0 },
    drawn,
  ]), [drawn]);
});

console.log(`\n${passed} vérifications réussies.`);
