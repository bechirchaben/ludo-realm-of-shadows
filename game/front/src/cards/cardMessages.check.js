// Contrôle des phrases des cartes : boutons, nombre de cartes, effets du tour et récit des
// événements, sans navigateur ni serveur. Lancement depuis la racine du projet :
//   node game/front/src/cards/cardMessages.check.js

import assert from "node:assert/strict";
import { findCard } from "./cardList.js";
import { cardBlockTitle, cardChoiceText, describeCardEvent, handCountText, turnEffects } from "./cardMessages.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const player = (id, name, progress) => ({
  id, name, pawns: IDS.map((character, pawn) => ({ pawn, character, progress: progress[pawn], shielded: false })),
});
const N = null;
// Alice (moi), Bob (Mage en 18), Chloé (Chevalier en 16).
const game = {
  you: 1,
  players: [player(1, "Alice", [N, 20, 30, 40]), player(2, "Bob", [7, N, 18, N]), player(3, "Chloé", [N, 16, N, 12])],
  turn: { loadedFace: null, bonus: false, sprintPending: false },
};
const say = (type, playerId, more, seenBy = game) => describeCardEvent({ type, playerId, ...more }, seenBy);
const asBob = { ...game, you: 2 };

check("nombre de cartes", () => {
  assert.equal(handCountText(0), "aucune carte");
  assert.equal(handCountText(1), "1 carte");
  assert.equal(handCountText(3), "3 cartes");
});

check("blocs : le nom de la carte une fois, avec ce qu'il faut choisir", () => {
  assert.equal(cardBlockTitle(findCard("loadedDice")), "Dé pipé\u00a0: choisissez votre prochain lancer");
  assert.equal(cardBlockTitle(findCard("doubleSprint")), "Sprint double");
  assert.equal(cardBlockTitle(findCard("cursedRoll")), "Lancer maudit\u00a0: choisissez l'adversaire");
  assert.equal(cardBlockTitle(findCard("forcePush")), "Poussée de force\u00a0: choisissez le héros à repousser");
});

check("boutons courts : face, Sprint double, adversaire, héros repoussé (capture, armure)", () => {
  assert.equal(cardChoiceText(game, findCard("loadedDice"), 4), "4");
  assert.equal(cardChoiceText(game, findCard("doubleSprint"), null), "Rejouer un tour complet après celui-ci");
  assert.equal(cardChoiceText(game, findCard("cursedRoll"), { playerId: 3 }), "Chloé");
  const push = (more) => cardChoiceText(game, findCard("forcePush"),
    { playerId: 2, pawn: 2, targetTo: 16, captured: [], resisted: [], ...more });
  assert.equal(push(), "Mage de Bob, 2 cases");
  assert.equal(push({ resisted: [{ playerId: 3, pawn: 1 }] }),
    "Mage de Bob, 2 cases (le Chevalier de Chloé résiste grâce à son armure)");
  assert.equal(push({ captured: [{ playerId: 3, pawn: 3 }, { playerId: 1, pawn: 3 }] }),
    "Mage de Bob, 2 cases et capturer le Voleur de Chloé et votre Voleur");
});

check("effets du tour : Dé pipé, tour en plus, Sprint double en attente", () => {
  assert.deepEqual(turnEffects(game), []);
  assert.deepEqual(turnEffects({ ...game, turn: null }), []);
  assert.deepEqual(turnEffects({ ...game, turn: { loadedFace: 6, bonus: true, sprintPending: true } }), [
    "Tour en plus (Sprint double)", "Dé pipé : prochain lancer à 6", "Sprint double : un tour en plus suivra",
  ]);
});

check("pioche : les cartes nommées seulement à celui qui pioche", () => {
  assert.equal(say("cardDrawn", 1, { count: 1, cards: ["loadedDice"], reason: "turn" }), "Vous piochez Dé pipé.");
  assert.equal(say("cardDrawn", 1, { count: 2, cards: ["loadedDice", "forcePush"], reason: "start" }),
    "Vous recevez Dé pipé et Poussée de force.");
  assert.equal(say("cardDrawn", 1, { count: 1, cards: ["cursedRoll"], reason: "capture" }),
    "Vous piochez Lancer maudit (capture).");
  assert.equal(say("cardDrawn", 2, { count: 1, cards: null, reason: "turn" }), "Bob pioche une carte.");
  assert.equal(say("cardDrawn", 2, { count: 2, cards: null, reason: "start" }), "Bob reçoit 2 cartes.");
  assert.equal(say("cardDrawn", 2, { count: 1, cards: null, reason: "capture" }), "Bob pioche une carte (capture).");
  // Même si une carte arrivait par erreur, elle n'est pas dite aux autres.
  assert.equal(say("cardDrawn", 2, { count: 1, cards: ["loadedDice"], reason: "turn" }), "Bob pioche une carte.");
});

check("cartes jouées : visibles de tous", () => {
  assert.equal(say("cardPlayed", 1, { card: "loadedDice", face: 6 }),
    "Vous jouez Dé pipé et choisissez 6 pour votre prochain lancer.");
  assert.equal(say("cardPlayed", 2, { card: "loadedDice", face: 2 }),
    "Bob joue Dé pipé et choisit 2 pour son prochain lancer.");
  assert.equal(say("cardPlayed", 1, { card: "doubleSprint" }),
    "Vous jouez Sprint double : vous rejouerez un tour complet après celui-ci.");
  assert.equal(say("cardPlayed", 2, { card: "doubleSprint" }),
    "Bob joue Sprint double et rejouera un tour complet après celui-ci.");
  assert.equal(say("cardPlayed", 2, { card: "cursedRoll", target: { playerId: 1 } }),
    "Bob joue Lancer maudit sur vous : votre prochain lancer sera divisé par 2.");
  assert.equal(say("cardPlayed", 1, { card: "cursedRoll", target: { playerId: 3 } }),
    "Vous jouez Lancer maudit sur Chloé : son prochain lancer sera divisé par 2.");
  const push = { card: "forcePush", target: { playerId: 2, pawn: 2 }, targetFrom: 18, targetTo: 16, captured: [], resisted: [] };
  assert.equal(say("cardPlayed", 1, push), "Vous jouez Poussée de force : le Mage de Bob recule de 2 cases.");
  assert.equal(say("cardPlayed", 1, { ...push, captured: [{ playerId: 3, pawn: 3 }], resisted: [{ playerId: 3, pawn: 1 }] }, asBob),
    "Alice joue Poussée de force : votre Mage recule de 2 cases. Capture : le Voleur de Chloé, retour à "
    + "l'écurie. Le Chevalier de Chloé résiste grâce à son armure.");
});

check("paquet mélangé, tour en plus ; autre événement : rien", () => {
  assert.equal(say("deckShuffled", 2, { count: 1 }), "La défausse est mélangée : le Paquet Jour a de nouveau 1 carte.");
  assert.equal(say("bonusTurn", 1), "Vous commencez votre tour en plus (Sprint double).");
  assert.equal(say("bonusTurn", 2), "Bob commence son tour en plus (Sprint double).");
  assert.equal(say("moved", 2), null);
});

console.log(`\n${passed} vérifications réussies.`);
