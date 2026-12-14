// Contrôle des phrases de départ, sans navigateur ni serveur.
//   node game/front/src/game/departure.check.js

import assert from "node:assert/strict";
import { departuresText, gameOverText, isWithdrawn, isWonByDeparture, leaveConsequence } from "./departure.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const NAMES = ["Alice", "Bob", "Chloé", "Driss"];
const pawns = (progress) => [0, 1, 2, 3].map((pawn) => ({ pawn, progress }));

/** Partie vue par Alice ; `ranks` : rang de chaque joueur, `left` : identifiants partis. */
const game = (status, ranks, { left = [], you = 1 } = {}) => ({
  status, you,
  players: ranks.map((rank, index) => ({
    id: index + 1, name: NAMES[index], rank, left: left.includes(index + 1),
    pawns: pawns(left.includes(index + 1) ? null : 12),
  })),
});
const say = (...args) => leaveConsequence(game(...args));
const continues = (rank) =>
  `La partie continuera sans vous : vous serez ${rank} et vos personnages quitteront le plateau.`;

check("salle d'attente : la place est libérée, ou la partie supprimée", () => {
  assert.equal(say("waiting", [null, null]), "Votre place sera libérée pour un autre joueur.");
  assert.equal(say("waiting", [null]), "Il n'y a que vous dans cette partie : elle sera supprimée.");
});

check("deux joueurs encore en jeu : l'autre gagne, si personne n'a déjà gagné", () => {
  assert.equal(say("playing", [null, null]), "Bob gagnera la partie.");
  assert.equal(say("playing", [null, null, 3], { left: [3] }), "Bob gagnera la partie.");
  assert.equal(say("playing", [null, 1, null]), "La partie se terminera et vous serez 3e.");
  assert.equal(say("playing", [null, 1, null, 4], { left: [4] }), "La partie se terminera et vous serez 3e.");
});

check("trois ou quatre encore en jeu : dernière place libre", () => {
  assert.equal(say("playing", [null, null, null]), continues("3e"));
  assert.equal(say("playing", [null, null, null, null]), continues("4e"));
  assert.equal(say("playing", [null, null, null, 4], { left: [4] }), continues("3e"));
  assert.equal(say("playing", [null, 1, null, null]), continues("4e"));
});

check("déjà classé ou partie finie : rien à perdre ; partie pas encore reçue : phrase sûre", () => {
  const nothing = "Vous n'avez rien à perdre : votre classement est gardé.";
  assert.equal(say("playing", [1, null, null]), nothing);
  assert.equal(say("finished", [2, 1]), nothing);
  assert.equal(leaveConsequence(null), "Vous ne pourrez plus revenir dans cette partie.");
});

check("personnages retirés : seulement si le joueur est parti avant d'être classé", () => {
  assert.equal(isWithdrawn({ left: true, pawns: pawns(null) }), true);
  assert.equal(isWithdrawn({ left: true, pawns: pawns(60) }), false);
  assert.equal(isWithdrawn({ left: false, pawns: pawns(null) }), false);
});

check("victoire par le départ des autres, ou normale", () => {
  const won = game("finished", [1, 2], { left: [2] });
  assert.equal(isWonByDeparture(won), true);
  assert.equal(gameOverText(won), "La partie est terminée : vous avez gagné !");
  won.players[0].pawns = pawns(60);
  assert.equal(isWonByDeparture(won), false);
  assert.equal(gameOverText(won), "La partie est terminée.");
  assert.equal(isWonByDeparture(game("playing", [null, null])), false);
});

check("un ou plusieurs départs dans une phrase", () => {
  assert.equal(departuresText(["Bob"]), "Bob a quitté la partie.");
  assert.equal(departuresText(["Bob", "Chloé"]), "Bob et Chloé ont quitté la partie.");
  assert.equal(departuresText(["Bob", "Chloé", "Driss"]), "Bob, Chloé et Driss ont quitté la partie.");
});

console.log(`\n${passed} vérifications réussies.`);
