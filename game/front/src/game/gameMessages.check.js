// Contrôle des phrases de la partie, sans navigateur ni serveur.
//   node game/front/src/game/gameMessages.check.js

import assert from "node:assert/strict";
import { choiceText, describeEvent, isHighlight, ofName, turnAnnouncement, turnInstruction, turnTitle } from "./gameMessages.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const player = (id, name) => ({
  id, name, rank: null, pawns: IDS.map((character, pawn) => ({ pawn, character, progress: pawn === 0 ? 12 : null })),
});
const players = [player(1, "Alice"), player(2, "Bob"), player(3, "Chloé"), player(4, "Driss")];
const state = (you, playerId, step, face = null) => ({
  status: "playing", you, players, turn: playerId ? { playerId, step, face, movablePawns: [] } : null,
});
const game = state(1, 1, "roll");
const moved = { type: "moved", playerId: 2, pawn: 0, from: 12, to: 16, captured: [], arrived: false };

check("élision : d'Alice, d'Élodie, de Bob", () => {
  assert.deepEqual(["Alice", "Élodie", "Bob"].map(ofName), ["d'Alice", "d'Élodie", "de Bob"]);
});

check("déplacements : sortie, une ou plusieurs cases, arrivée", () => {
  assert.equal(describeEvent(moved, game), "Le Cheval de Bob avance de 4 cases.");
  assert.equal(describeEvent({ ...moved, to: 13 }, game), "Le Cheval de Bob avance de 1 case.");
  assert.equal(describeEvent({ ...moved, playerId: 1 }, game), "Votre Cheval avance de 4 cases.");
  assert.equal(describeEvent({ ...moved, pawn: 2, from: null, to: 0 }, game), "Le Mage de Bob sort de l'écurie.");
  assert.equal(describeEvent({ ...moved, playerId: 1, from: 53, to: 56, arrived: true }, game),
    "Votre Cheval est arrivé dans la Zone de Victoire !");
});

check("captures : une ou plusieurs, la mienne est dite « votre »", () => {
  assert.equal(describeEvent({ ...moved, captured: [{ playerId: 1, pawn: 3 }] }, game),
    "Le Cheval de Bob avance de 4 cases. Capture : votre Voleur, retour à l'écurie.");
  assert.equal(describeEvent({ ...moved, playerId: 1, captured: [{ playerId: 2, pawn: 1 }, { playerId: 3, pawn: 2 }] }, game),
    "Votre Cheval avance de 4 cases. Capture : le Chevalier de Bob et le Mage de Chloé, retour à l'écurie.");
});

check("arrivées, temps écoulé, classement, fin", () => {
  const say = (type, playerId, more) => describeEvent({ type, playerId, ...more }, game);
  assert.equal(say("joined", 2), "Bob a rejoint la partie.");
  assert.equal(say("timedOut", 2), "Temps écoulé pour Bob.");
  assert.equal(say("timedOut", 1), "Temps écoulé : votre tour est terminé.");
  assert.equal(say("finished", 2, { rank: 1 }), "Bob a gagné la partie !");
  assert.equal(say("finished", 1, { rank: 1 }), "Vous avez gagné la partie !");
  assert.equal(say("finished", 2, { rank: 3 }), "Bob termine 3e.");
  assert.equal(say("gameOver", 2), "La partie est terminée.");
  assert.equal(say("joined", 99), null);
  assert.equal(say("inconnu", 1), null);
});

check("événements marquants : capture, arrivée, troisième 6, temps écoulé, classement", () => {
  const highlights = [{ ...moved, captured: [{ playerId: 1, pawn: 3 }] }, { ...moved, arrived: true },
    { type: "rolled", turnCancelled: true }, { type: "timedOut" }, { type: "finished", rank: 2 }];
  const ordinary = [moved, { type: "rolled", turnCancelled: false }, { type: "joined" }, { type: "started" }, { type: "gameOver" }];
  assert.deepEqual(highlights.map(isHighlight), highlights.map(() => true));
  assert.deepEqual(ordinary.map(isHighlight), ordinary.map(() => false));
});

check("titre et consigne du tour", () => {
  assert.equal(turnTitle(game), "À vous de jouer");
  assert.equal(turnTitle(state(1, 2, "roll")), "Au tour de Bob");
  assert.equal(turnTitle({ ...game, status: "finished", turn: null }), "Partie terminée");
  assert.equal(turnInstruction(state(1, 1, "move", 4)), "Vous avez fait 4 : choisissez un personnage.");
  assert.equal(turnInstruction(state(1, 2, "roll")), "Bob doit lancer le dé.");
  assert.equal(turnInstruction(state(1, null)), "");
});

check("annonce du tour : seulement quand il y a du nouveau", () => {
  assert.equal(turnAnnouncement(null, state(1, 2, "roll")), "Au tour de Bob.");
  assert.equal(turnAnnouncement(state(1, 4, "roll"), game), "À vous de jouer. Lancez le dé.");
  assert.equal(turnAnnouncement(game, game), null);
  assert.equal(turnAnnouncement(game, state(1, 1, "move", 4)), "Choisissez un personnage.");
  assert.equal(turnAnnouncement(state(1, 2, "roll"), state(1, 2, "move", 4)), null);
  assert.equal(turnAnnouncement(state(1, 2, "move", 6), state(1, 2, "roll")), "Bob relance.");
  assert.equal(turnAnnouncement(state(1, 1, "move", 6), game), "Vous relancez le dé.");
  assert.equal(turnAnnouncement(game, state(1, null)), null);
});

check("texte des boutons de choix", () => {
  assert.equal(choiceText(players[0], 0, 4), "Cheval\u00a0: avancer de 4 cases");
  assert.equal(choiceText(players[0], 1, 6), "Chevalier\u00a0: sortir de l'écurie");
});

console.log(`\n${passed} vérifications réussies.`);
