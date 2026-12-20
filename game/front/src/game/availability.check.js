// Contrôle des raisons écrites sur une carte ou une tuile de pouvoir grisée, sans
// navigateur ni serveur.
//   node game/front/src/game/availability.check.js

import assert from "node:assert/strict";
import { REASONS, cardReason, powerReason } from "./availability.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const pawns = (...progress) => progress.map((value, pawn) => ({ pawn, character: IDS[pawn], progress: value }));
// Moi (3) : Chevalier en 20, Mage à l'écurie, Voleur dans le couloir (57).
const game = (turn, hand = ["loadedDice", "cursedRoll"]) => ({
  you: 3,
  hand,
  players: [{ id: 3, pawns: pawns(10, 20, null, 57) }, { id: 5, pawns: pawns(5, 8, null, null) }],
  turn: {
    playerId: 3, step: "roll", sixesInARow: 0, bonus: false,
    cardPlayed: false, cards: [], powerUsed: false, powers: [], ...turn,
  },
});

check("carte proposée par le serveur : aucune raison", () => {
  const offered = game({ cards: [{ card: "loadedDice", faces: [1, 2, 3, 4, 5, 6] }] });
  assert.equal(cardReason(offered, "loadedDice"), null);
  assert.equal(cardReason(offered, "cursedRoll"), REASONS.noCardTarget, "carte d'attaque sans cible");
});

check("carte : pas mon tour, carte déjà jouée, après le lancer, tour en plus", () => {
  assert.equal(cardReason(game({ playerId: 5 }), "loadedDice"), "pas votre tour");
  assert.equal(cardReason({ ...game(), turn: null }, "loadedDice"), "pas votre tour");
  assert.equal(cardReason(game({ cardPlayed: true, step: "move" }), "loadedDice"), "carte du tour déjà jouée");
  assert.equal(cardReason(game({ step: "move" }), "loadedDice"), "après le lancer");
  assert.equal(cardReason(game({ sixesInARow: 1 }), "loadedDice"), "après le lancer", "relance après un 6");
  assert.equal(cardReason(game({ bonus: true }), "doubleSprint"), "pas pendant un tour en plus");
  assert.equal(cardReason(game({ bonus: true }), "loadedDice"), "pas maintenant");
});

check("pouvoir proposé par le serveur : aucune raison, même si un autre héros n'en a pas", () => {
  const offered = game({ powers: [{ power: "shieldBash", pawn: 1, targets: [] }] });
  assert.equal(powerReason(offered, 1, "shieldBash"), null);
  assert.equal(powerReason(offered, 2, "swap"), "héros à l'écurie");
});

check("pouvoir : dans l'ordre, pas mon tour, hors du circuit, déjà utilisé, après le lancer", () => {
  assert.equal(powerReason(game({ playerId: 5 }), 1, "shieldBash"), "pas votre tour");
  assert.equal(powerReason(game({ powerUsed: true }), 2, "swap"), "héros à l'écurie");
  assert.equal(powerReason(game({ powerUsed: true }), 3, "steal"), "pas sur le circuit");
  assert.equal(powerReason(game({ powerUsed: true, step: "move" }), 1, "shieldBash"), "pouvoir du tour déjà utilisé");
  assert.equal(powerReason(game({ step: "move" }), 1, "shieldBash"), "après le lancer");
  assert.equal(powerReason(game(), 1, "shieldBash"), "aucune cible à portée");
});

check("relance après une capture (dernier lancer : le mien) : raison neutre, jamais « aucune cible »", () => {
  const relaunch = { ...game(), lastRoll: { playerId: 3, face: 4 } };
  assert.equal(cardReason(relaunch, "cursedRoll"), "pas maintenant");
  assert.equal(cardReason(relaunch, "loadedDice"), "pas maintenant");
  assert.equal(powerReason(relaunch, 1, "shieldBash"), "pas maintenant");
  assert.equal(cardReason({ ...relaunch, turn: { ...relaunch.turn, bonus: true } }, "doubleSprint"), "pas pendant un tour en plus");
  const othersRolled = { ...game(), lastRoll: { playerId: 5, face: 4 } };
  assert.equal(powerReason(othersRolled, 1, "shieldBash"), "aucune cible à portée", "dernier lancer d'un autre");
  assert.equal(cardReason(othersRolled, "cursedRoll"), "aucune cible possible");
});

check("Vol à la tire : permis main pleine (règle 39) ; choix en attente : tout attend", () => {
  const thiefOnCircuit = (hand, turn = {}) => {
    const state = game(turn, hand);
    state.players[0].pawns[3].progress = 30;
    return state;
  };
  assert.equal(powerReason(thiefOnCircuit(["a", "b", "c", "d"]), 3, "steal"), "aucune cible à portée");
  assert.equal(powerReason(thiefOnCircuit(["a", "b", "c"]), 3, "steal"), "aucune cible à portée");
  const waiting = thiefOnCircuit(["a", "b", "c", "d"], { stealChoice: { card: "loadedDice" }, powerUsed: true });
  assert.equal(powerReason(waiting, 1, "shieldBash"), REASONS.stealChoice);
  assert.equal(cardReason(waiting, "a"), "choisissez d'abord quoi faire de la carte volée");
});

console.log(`\n${passed} vérifications réussies.`);
