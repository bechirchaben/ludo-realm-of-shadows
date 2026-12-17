// Contrôle des phrases des pouvoirs : boutons et récit, sans navigateur ni serveur.
//   node game/front/src/powers/powerMessages.check.js

import assert from "node:assert/strict";
import { describeEvent, isHighlight } from "../game/gameMessages.js";
import { describePower, powerChoiceText } from "./powerMessages.js";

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
// Alice (moi) : Chevalier en 20, Mage en 30. Bob : Cheval en 7, Mage en 2. Chloé : Voleur en 12.
const game = {
  you: 1,
  players: [player(1, "Alice", [N, 20, 30, 40]), player(2, "Bob", [7, N, 2, N]), player(3, "Chloé", [N, 15, N, 12])],
};
const SHIELD_BASH = { power: "shieldBash", pawn: 1 };
const SWAP = { power: "swap", pawn: 2 };
const target = (playerId, pawn, more) => ({ playerId, pawn, to: 20, targetTo: 4, captured: [], resisted: [], ...more });

check("Coup de bouclier : recul, captures (même les miennes), armure", () => {
  const say = (more) => powerChoiceText(game, SHIELD_BASH, target(2, 0, more));
  assert.equal(say(), "Chevalier\u00a0: repousser le Cheval de Bob de 3 cases");
  // Recul plus court : il s'arrête sur sa case de départ (calculé par le serveur).
  assert.equal(powerChoiceText(game, SHIELD_BASH, target(2, 2, { targetTo: 0 })),
    "Chevalier\u00a0: repousser le Mage de Bob de 2 cases");
  assert.equal(say({ captured: [{ playerId: 3, pawn: 3 }, { playerId: 1, pawn: 3 }] }),
    "Chevalier\u00a0: repousser le Cheval de Bob de 3 cases et capturer le Voleur de Chloé et votre Voleur");
  assert.equal(say({ resisted: [{ playerId: 3, pawn: 1 }] }),
    "Chevalier\u00a0: repousser le Cheval de Bob de 3 cases (le Chevalier de Chloé résiste grâce à son armure)");
  assert.equal(say({ captured: [{ playerId: 3, pawn: 3 }], resisted: [{ playerId: 3, pawn: 1 }, { playerId: 1, pawn: 1 }] }),
    "Chevalier\u00a0: repousser le Cheval de Bob de 3 cases et capturer le Voleur de Chloé "
    + "(le Chevalier de Chloé et votre Chevalier résistent grâce à leur armure)");
});

check("Échange téléporté : avec qui, et où arrive le Mage", () => {
  const say = (playerId, pawn, to) => powerChoiceText(game, SWAP, target(playerId, pawn, { to }));
  assert.equal(say(2, 0, 34), "Mage\u00a0: échanger sa place avec le Cheval de Bob, 4 cases plus loin");
  assert.equal(say(1, 3, 31), "Mage\u00a0: échanger sa place avec votre Voleur, 1 case plus loin");
  assert.equal(say(3, 3, 26), "Mage\u00a0: échanger sa place avec le Voleur de Chloé, 4 cases en arrière");
});

const bash = {
  type: "powerUsed", playerId: 2, power: "shieldBash", pawn: 1, target: { playerId: 1, pawn: 2 },
  from: 31, to: 31, targetFrom: 30, targetTo: 27, captured: [], resisted: [],
};

check("récit : Coup de bouclier, avec captures et armure, sans relance", () => {
  assert.equal(describePower(bash, game), "Le Chevalier de Bob repousse votre Mage de 3 cases (Coup de bouclier).");
  assert.equal(describePower({ ...bash, playerId: 1, pawn: 1, target: { playerId: 2, pawn: 0 } }, game),
    "Votre Chevalier repousse le Cheval de Bob de 3 cases (Coup de bouclier).");
  assert.equal(describePower({ ...bash, captured: [{ playerId: 3, pawn: 3 }], resisted: [{ playerId: 3, pawn: 1 }] }, game),
    "Le Chevalier de Bob repousse votre Mage de 3 cases (Coup de bouclier). Capture : le Voleur de Chloé, "
    + "retour à l'écurie. Le Chevalier de Chloé résiste grâce à son armure.");
});

check("récit : Échange téléporté", () => {
  const swap = { ...bash, power: "swap", pawn: 2, target: { playerId: 2, pawn: 0 }, from: 30, to: 34 };
  assert.equal(describePower({ ...swap, playerId: 1 }, game),
    "Votre Mage échange sa place avec le Cheval de Bob (Échange téléporté).");
  assert.equal(describePower({ ...swap, target: { playerId: 1, pawn: 3 } }, game),
    "Le Mage de Bob échange sa place avec votre Voleur (Échange téléporté).");
});

check("journal et fait marquant : tout pouvoir utilisé est marquant", () => {
  assert.equal(describeEvent(bash, game), describePower(bash, game));
  assert.equal(isHighlight(bash), true);
  assert.equal(isHighlight({ ...bash, power: "swap" }), true);
});

console.log(`\n${passed} vérifications réussies.`);
