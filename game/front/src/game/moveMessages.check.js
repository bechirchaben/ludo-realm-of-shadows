// Contrôle des phrases d'un déplacement : récit et bouton du choix, sans navigateur
// ni serveur.
//   node game/front/src/game/moveMessages.check.js

import assert from "node:assert/strict";
import { choiceText, describeMove } from "./moveMessages.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const player = (id, name) => ({
  id, name, pawns: IDS.map((character, pawn) => ({ pawn, character, progress: pawn === 0 ? 12 : null })),
});
const game = { you: 1, players: [player(1, "Alice"), player(2, "Bob"), player(3, "Chloé"), player(4, "Driss")] };
const moved = {
  type: "moved", playerId: 2, pawn: 0, from: 12, to: 16, bounced: false, trot: false,
  captured: [], resisted: [], arrived: false, extraRoll: false,
};
const KNIGHT = 1;

check("déplacements : sortie, une ou plusieurs cases, arrivée", () => {
  assert.equal(describeMove(moved, game), "Le Cheval de Bob avance de 4 cases.");
  assert.equal(describeMove({ ...moved, to: 13 }, game), "Le Cheval de Bob avance de 1 case.");
  assert.equal(describeMove({ ...moved, playerId: 1 }, game), "Votre Cheval avance de 4 cases.");
  assert.equal(describeMove({ ...moved, pawn: 2, from: null, to: 0 }, game), "Le Mage de Bob sort de l'écurie.");
  assert.equal(describeMove({ ...moved, playerId: 1, from: 59, to: 60, arrived: true }, game),
    "Votre Cheval est arrivé dans la Zone de Victoire !");
});

check("couloir : entrée, case suivante, recul, retour à sa place", () => {
  const say = (from, to, more) => describeMove({ ...moved, from, to, ...more }, game);
  assert.equal(say(51, 54), "Le Cheval de Bob avance de 3 cases.");
  assert.equal(say(51, 55, { pawn: 2 }), "Le Mage de Bob entre dans le couloir, case 1.");
  assert.equal(say(54, 55), "Le Cheval de Bob entre dans le couloir, case 1.");
  assert.equal(say(56, 57), "Le Cheval de Bob avance à la case 3 du couloir.");
  const bounced = { playerId: 1, bounced: true };
  assert.equal(say(51, 52, bounced), "Votre Cheval va jusqu'à l'entrée du couloir, puis recule de 2 cases.");
  assert.equal(say(50, 52, bounced), say(51, 52, bounced));
  assert.equal(say(51, 51, bounced), "Votre Cheval va jusqu'à l'entrée du couloir, puis revient à sa place.");
  assert.equal(say(54, 49, bounced), "Votre Cheval est devant le couloir et recule de 5 cases.");
  assert.equal(say(54, 52, { bounced: true }), "Le Cheval de Bob est devant le couloir et recule de 2 cases.");
  assert.equal(say(53, 49, { bounced: true, captured: [{ playerId: 1, pawn: 3 }] }),
    "Le Cheval de Bob va jusqu'à l'entrée du couloir, puis recule de 5 cases. Capture : votre Voleur, retour à l'écurie.");
});

check("captures : une ou plusieurs, la mienne est dite « votre »", () => {
  assert.equal(describeMove({ ...moved, captured: [{ playerId: 1, pawn: 3 }] }, game),
    "Le Cheval de Bob avance de 4 cases. Capture : votre Voleur, retour à l'écurie.");
  assert.equal(describeMove({ ...moved, playerId: 1, captured: [{ playerId: 2, pawn: 1 }, { playerId: 3, pawn: 2 }] }, game),
    "Votre Cheval avance de 4 cases. Capture : le Chevalier de Bob et le Mage de Chloé, retour à l'écurie.");
});

check("trot : dit avec la distance vraiment parcourue", () => {
  assert.equal(describeMove({ ...moved, trot: true }, game), "Le Cheval de Bob avance de 4 cases au trot.");
  assert.equal(describeMove({ ...moved, playerId: 1, to: 14, trot: true }, game), "Votre Cheval avance de 2 cases au trot.");
});

check("armure : le Chevalier résiste, un ou plusieurs, avec ou sans capture", () => {
  const say = (more) => describeMove({ ...moved, ...more }, game);
  assert.equal(say({ playerId: 1, resisted: [{ playerId: 2, pawn: KNIGHT }] }),
    "Votre Cheval avance de 4 cases. Le Chevalier de Bob résiste grâce à son armure.");
  assert.equal(say({ resisted: [{ playerId: 1, pawn: KNIGHT }] }),
    "Le Cheval de Bob avance de 4 cases. Votre Chevalier résiste grâce à son armure.");
  assert.equal(say({ resisted: [{ playerId: 3, pawn: KNIGHT }, { playerId: 1, pawn: KNIGHT }] }),
    "Le Cheval de Bob avance de 4 cases. Le Chevalier de Chloé et votre Chevalier résistent grâce à leur armure.");
  assert.equal(say({ captured: [{ playerId: 1, pawn: 2 }], resisted: [{ playerId: 3, pawn: KNIGHT }], extraRoll: true }),
    "Le Cheval de Bob avance de 4 cases. Capture : votre Mage, retour à l'écurie. "
    + "Le Chevalier de Chloé résiste grâce à son armure. Bob relance.");
});

check("relance : la même phrase après un 6 et après une capture, une seule fois", () => {
  const say = (more) => describeMove({ ...moved, extraRoll: true, ...more }, game);
  assert.equal(say({ to: 18 }), "Le Cheval de Bob avance de 6 cases. Bob relance.");
  assert.equal(say({ playerId: 1, to: 18 }), "Votre Cheval avance de 6 cases. Vous relancez le dé.");
  assert.equal(say({ playerId: 1, to: 16, trot: true, captured: [{ playerId: 2, pawn: 2 }] }),
    "Votre Cheval avance de 4 cases au trot. Capture : le Mage de Bob, retour à l'écurie. Vous relancez le dé.");
});

/** Bouton du choix : mon personnage `pawn`, parti de `from`, avec un élément de `turn.moves`. */
function choice(pawn, from, to, more) {
  const me = player(1, "Alice");
  me.pawns[pawn].progress = from;
  const move = { pawn, to, bounced: false, trot: false, jump: false, captured: [], ...more };
  return choiceText({ ...game, players: [me, ...game.players.slice(1)] }, move);
}

check("texte des boutons de choix", () => {
  assert.equal(choice(0, 12, 16), "Cheval\u00a0: avancer de 4 cases");
  assert.equal(choice(1, null, 0), "Chevalier\u00a0: sortir de l'écurie");
  const back = { bounced: true };
  const expected = [
    [12, 13, {}, "avancer de 1 case"],
    [51, 54, {}, "avancer de 3 cases"],
    [51, 55, {}, "entrer dans le couloir"],
    [54, 55, {}, "entrer dans le couloir"],
    [51, 52, back, "avancer, puis reculer de 2 cases"],
    [50, 52, back, "avancer, puis reculer de 2 cases"],
    [51, 51, back, "avancer, puis revenir à sa place"],
    [54, 49, back, "reculer de 5 cases"],
    [56, 57, {}, "aller à la case 3 du couloir"],
    [59, 60, {}, "arriver à la case 6"],
  ];
  for (const [from, to, more, action] of expected) assert.equal(choice(2, from, to, more), `Mage\u00a0: ${action}`);
});

check("boutons : trot, et captures du plus simple au recul", () => {
  const mage = { playerId: 2, pawn: 2 };
  assert.equal(choice(0, 12, 16, { trot: true }), "Cheval\u00a0: avancer de 4 cases (trot)");
  assert.equal(choice(0, 12, 16, { trot: true, captured: [mage] }),
    "Cheval\u00a0: avancer de 4 cases (trot) et capturer le Mage de Bob");
  assert.equal(choice(3, 12, 14, { captured: [mage, { playerId: 4, pawn: 3 }] }),
    "Voleur\u00a0: avancer de 2 cases et capturer le Mage de Bob et le Voleur de Driss");
  assert.equal(choice(3, 51, 52, { bounced: true, captured: [mage] }),
    "Voleur\u00a0: avancer, puis reculer de 2 cases et capturer le Mage de Bob");
});

check("Saut d'obstacle : bouton et récit disent que le pouvoir du tour est utilisé", () => {
  const jump = { jump: true };
  assert.equal(choice(0, 12, 17, jump), "Cheval\u00a0: avancer de 5 cases en sautant le blocage (pouvoir du tour)");
  assert.equal(choice(0, 12, 18, { jump: true, trot: true, captured: [{ playerId: 2, pawn: 2 }] }),
    "Cheval\u00a0: avancer de 6 cases (trot) en sautant le blocage et capturer le Mage de Bob (pouvoir du tour)");
  assert.equal(describeMove({ ...moved, to: 17, jump: true }, game),
    "Le Cheval de Bob avance de 5 cases. Il saute par-dessus un blocage (Saut d'obstacle).");
  assert.equal(describeMove({ ...moved, playerId: 1, jump: true, trot: true, captured: [{ playerId: 2, pawn: 2 }], extraRoll: true }, game),
    "Votre Cheval avance de 4 cases au trot. Il saute par-dessus un blocage (Saut d'obstacle). "
    + "Capture : le Mage de Bob, retour à l'écurie. Vous relancez le dé.");
});

console.log(`\n${passed} vérifications réussies.`);
