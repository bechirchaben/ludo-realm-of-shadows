// Contrôle des phrases de la partie, sans navigateur ni serveur. Celles d'un
// déplacement sont contrôlées par moveMessages.check.js.
//   node game/front/src/game/gameMessages.check.js

import assert from "node:assert/strict";
import {
  describeEvent, isHighlight, newHostMessage, playerCount, turnAnnouncement, turnInstruction, turnTitle,
  waitingAdvice, waitingAnnouncement,
} from "./gameMessages.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const player = (id, name) => ({
  id, name, rank: null, left: false, pawns: IDS.map((character, pawn) => ({ pawn, character, progress: pawn === 0 ? 12 : null })),
});
const players = [player(1, "Alice"), player(2, "Bob"), player(3, "Chloé"), player(4, "Driss")];
const state = (you, playerId, step, face = null) => ({
  status: "playing", you, players,
  turn: playerId ? { playerId, step, face, moves: [], powerUsed: false, powers: [], cardPlayed: false, cards: [] } : null,
});
const game = state(1, 1, "roll");
const moved = {
  type: "moved", playerId: 2, pawn: 0, from: 12, to: 16, bounced: false, trot: false,
  captured: [], resisted: [], arrived: false, extraRoll: false,
};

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

check("départ : le nom vient de l'événement, même si le joueur n'est plus dans la partie", () => {
  assert.equal(describeEvent({ type: "left", playerId: 2, name: "Bob", rank: 4 }, game), "Bob a quitté la partie.");
  assert.equal(describeEvent({ type: "left", playerId: 99, name: "Zoé", rank: null }, game), "Zoé a quitté la partie.");
  // Les autres événements d'un joueur parti de la salle d'attente sont passés sous silence.
  for (const type of ["joined", "started", "rolled", "moved", "timedOut", "finished", "gameOver", "rematch"]) {
    assert.equal(describeEvent({ ...moved, type, playerId: 99 }, game), null);
  }
  assert.equal(describeEvent({ ...moved, captured: [{ playerId: 99, pawn: 1 }] }, game),
    "Le Cheval de Bob avance de 4 cases. Capture : un personnage, retour à l'écurie.");
});

check("relance, et fin par le départ des autres : le vainqueur est nommé", () => {
  assert.equal(describeEvent({ type: "rematch", playerId: 1 }, { ...game, you: 2 }), "Alice relance une partie.");
  assert.equal(describeEvent({ type: "rematch", playerId: 1 }, game), "Vous avez relancé une partie.");
  const won = { ...game, status: "finished", turn: null,
    players: [{ ...players[0], rank: 1 }, { ...players[1], rank: 2, left: true }] };
  const over = { type: "gameOver", playerId: 1 };
  assert.equal(describeEvent(over, won), "La partie est terminée : vous avez gagné !");
  assert.equal(describeEvent(over, { ...won, you: 2 }), "La partie est terminée : Alice a gagné !");
});

check("début de partie : le vrai nombre de joueurs", () => {
  const started = { type: "started", playerId: 1 };
  const say = (count) => describeEvent(started, { ...game, players: players.slice(0, count) });
  assert.deepEqual([2, 3, 4].map(say), ["La partie commence à 2 joueurs.", "La partie commence à 3 joueurs.", "La partie commence à 4 joueurs."]);
});

const waiting = (you, count) => ({ status: "waiting", you, hostId: 1, turn: null, players: players.slice(0, count) });

check("salle d'attente : nombre de joueurs et conseil, pour l'hôte et les autres", () => {
  assert.deepEqual([1, 2, 4].map((count) => playerCount(waiting(1, count))),
    ["1 joueur sur 4", "2 joueurs sur 4", "4 joueurs sur 4"]);
  assert.equal(waitingAdvice(waiting(1, 1)), "Il faut au moins 2 joueurs pour lancer la partie.");
  assert.equal(waitingAdvice(waiting(1, 2)), "Vous pouvez lancer la partie ou attendre d'autres joueurs.");
  assert.equal(waitingAdvice(waiting(1, 3)), waitingAdvice(waiting(1, 2)));
  assert.equal(waitingAdvice(waiting(1, 4)), "Tout le monde est là : vous pouvez lancer la partie.");
  assert.equal(waitingAdvice(waiting(2, 2)), "En attente d'Alice, qui lancera la partie.");
  assert.equal(waitingAdvice({ ...waiting(1, 2), hostId: 2 }), "En attente de Bob, qui lancera la partie.");
});

check("annonce de la salle d'attente : une fois par changement de conseil", () => {
  const say = (you, from, to) => waitingAnnouncement(from && waiting(you, from), waiting(you, to));
  assert.equal(say(1, 1, 2), "Vous pouvez lancer la partie ou attendre d'autres joueurs.");
  assert.equal(say(1, 2, 3), null);
  assert.equal(say(1, 3, 4), "Tout le monde est là : vous pouvez lancer la partie.");
  // Page rechargée : l'hôte l'entend de nouveau.
  assert.equal(say(1, null, 2), "Vous pouvez lancer la partie ou attendre d'autres joueurs.");
  assert.equal(say(2, null, 2), "En attente d'Alice, qui lancera la partie.");
  assert.equal(say(2, 2, 3), null);
  assert.equal(waitingAnnouncement(waiting(1, 2), game), null);
});

check("l'hôte part : le suivant apprend qu'il peut lancer, les autres qui ils attendent", () => {
  const room = (you, ...ids) => ({ status: "waiting", you, hostId: ids[0], turn: null, players: ids.map((id) => players[id - 1]) });
  const say = (you, after) => waitingAnnouncement(room(you, 1, 2, 3), room(you, ...after));
  assert.equal(say(2, [2, 3]), "Vous pouvez maintenant lancer la partie.");
  assert.equal(say(3, [2, 3]), "En attente de Bob, qui lancera la partie.");
  assert.equal(waitingAnnouncement(room(2, 1, 2), room(2, 2)),
    "C'est maintenant vous qui lancerez la partie, dès qu'il y aura 2 joueurs.");
  // Un autre départ, une page rechargée ou le début de la partie ne changent pas d'hôte.
  assert.equal(newHostMessage(room(1, 1, 2, 3), room(1, 1, 3)), null);
  assert.equal(newHostMessage(null, room(2, 2, 3)), null);
  assert.equal(newHostMessage(room(2, 1, 2), { ...room(2, 2), status: "playing" }), null);
});

check("événements marquants : capture, armure, arrivée, troisième 6, temps écoulé, classement", () => {
  const highlights = [{ ...moved, captured: [{ playerId: 1, pawn: 3 }] }, { ...moved, arrived: true },
    { ...moved, resisted: [{ playerId: 1, pawn: 1 }] },
    { type: "rolled", turnCancelled: true }, { type: "timedOut" }, { type: "finished", rank: 2 },
    { type: "left", rank: 4 }];
  const ordinary = [moved, { ...moved, trot: true, extraRoll: true }, { type: "rolled", turnCancelled: false }, { type: "joined" }, { type: "started" }, { type: "gameOver" },
    { type: "left", rank: null }, { type: "rematch" }];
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

check("consigne avant mon lancer : pouvoir proposé, ou déjà utilisé", () => {
  const withTurn = (base, more) => ({ ...base, turn: { ...base.turn, ...more } });
  const offered = withTurn(game, { powers: [{ power: "swap", pawn: 2, targets: [] }] });
  assert.equal(turnInstruction(offered), "Lancez le dé, ou utilisez d'abord un pouvoir.");
  assert.equal(turnInstruction(withTurn(game, { powerUsed: true })), "Pouvoir du tour utilisé\u00a0: lancez le dé.");
  assert.equal(turnInstruction(game), "Lancez le dé.");
  // Pour les autres, rien ne change.
  assert.equal(turnInstruction(withTurn(state(1, 2, "roll"), { powerUsed: true })), "Bob doit lancer le dé.");
  assert.equal(turnAnnouncement(state(1, 2, "roll"), offered), "À vous de jouer. Lancez le dé, ou utilisez d'abord un pouvoir.");
  // Après le pouvoir, le joueur et l'étape ne changent pas : le récit du pouvoir suffit.
  assert.equal(turnAnnouncement(offered, withTurn(game, { powerUsed: true })), null);
});

check("consigne avant mon lancer : carte proposée, ou déjà jouée", () => {
  const withTurn = (base, more) => ({ ...base, turn: { ...base.turn, ...more } });
  const cards = [{ card: "doubleSprint" }];
  const powers = [{ power: "swap", pawn: 2, targets: [] }];
  assert.equal(turnInstruction(withTurn(game, { cards })), "Lancez le dé, ou jouez d'abord une carte.");
  assert.equal(turnInstruction(withTurn(game, { cards, powers })),
    "Lancez le dé, ou jouez d'abord une carte ou un pouvoir.");
  assert.equal(turnInstruction(withTurn(game, { cardPlayed: true, powers })), "Lancez le dé, ou utilisez d'abord un pouvoir.");
  assert.equal(turnInstruction(withTurn(game, { cardPlayed: true })), "Carte du tour jouée\u00a0: lancez le dé.");
  assert.equal(turnInstruction(withTurn(game, { cardPlayed: true, powerUsed: true })),
    "Carte et pouvoir du tour joués\u00a0: lancez le dé.");
  assert.equal(turnInstruction(withTurn(state(1, 2, "roll"), { cardPlayed: true })), "Bob doit lancer le dé.");
});

check("événements de cartes : racontés, et marquants quand une carte est jouée", () => {
  const say = (type, playerId, more) => describeEvent({ type, playerId, ...more }, game);
  assert.equal(say("cardDrawn", 1, { count: 1, cards: ["loadedDice"], reason: "turn" }), "Vous piochez Dé pipé.");
  assert.equal(say("cardDrawn", 2, { count: 1, cards: null, reason: "turn" }), "Bob pioche une carte.");
  assert.equal(say("bonusTurn", 2), "Bob commence son tour en plus (Sprint double).");
  assert.equal(say("deckShuffled", 2, { count: 7 }), "La défausse est mélangée\u00a0: le Paquet Jour a de nouveau 7 cartes.");
  assert.match(say("cardPlayed", 2, { card: "doubleSprint" }), /^Bob joue Sprint double/);
  for (const type of ["cardPlayed", "bonusTurn"]) assert.equal(isHighlight({ type }), true, type);
  for (const type of ["cardDrawn", "deckShuffled"]) assert.equal(isHighlight({ type }), false, type);
});

check("annonce du tour : seulement quand il y a du nouveau", () => {
  assert.equal(turnAnnouncement(null, state(1, 2, "roll")), "Au tour de Bob.");
  assert.equal(turnAnnouncement(state(1, 4, "roll"), game), "À vous de jouer. Lancez le dé.");
  assert.equal(turnAnnouncement(game, game), null);
  assert.equal(turnAnnouncement(game, state(1, 1, "move", 4)), "Choisissez un personnage.");
  assert.equal(turnAnnouncement(state(1, 2, "roll"), state(1, 2, "move", 4)), null);
  // Relance : dite une seule fois, par l'événement (moveMessages.check.js, gameView.check.js).
  assert.equal(turnAnnouncement(state(1, 2, "move", 6), state(1, 2, "roll")), null);
  assert.equal(turnAnnouncement(state(1, 1, "move", 6), game), null);
  assert.equal(turnAnnouncement(game, state(1, null)), null);
});

console.log(`\n${passed} vérifications réussies.`);
