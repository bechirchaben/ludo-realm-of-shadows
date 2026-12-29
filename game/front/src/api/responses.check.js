// Contrôle de la lecture des réponses du serveur et des messages d'erreur,
// sans navigateur ni serveur. Lancement depuis la racine du projet :
//   node game/front/src/api/responses.check.js

import assert from "node:assert/strict";
import { readEntry, readEvents, readGame, readState } from "./responses.js";
import { ApiError, ServerUnreachableError, actionErrorMessage, entryErrorMessages, toApiError } from "./apiErrors.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const CHARACTER_IDS = ["horse", "knight", "mage", "thief"];
const player = (id, seat, camp, progress = [null, null, null, null]) => ({
  id, seat, camp, name: `Joueur ${seat}`, rank: null, left: false, handCount: 0, cursed: false, skipNext: false,
  pawns: progress.map((value, pawn) => ({ pawn, character: CHARACTER_IDS[pawn], progress: value, shielded: false, hidden: false, cooldown: 0 })),
});

// Exemple du contrat, complété à 4 joueurs.
const game = {
  id: 12, code: "K7M2QX", status: "playing", version: 41, you: 3, hostId: 3, rematch: false,
  players: [
    { ...player(3, 1, "red", [12, null, 57, 60]), handCount: 2 },
    { ...player(4, 2, "blue"), handCount: 4, cursed: true }, player(5, 3, "green"), player(6, 4, "pink"),
  ],
  turn: {
    playerId: 3, step: "move", face: 6, sixesInARow: 1,
    moves: [
      { pawn: 0, to: 18, bounced: false, trot: false, shadow: false, jump: false, captured: [{ playerId: 5, pawn: 2 }] },
      { pawn: 1, to: 0, bounced: false, trot: false, shadow: false, jump: false, captured: [] },
    ],
    powerUsed: false,
    powers: [],
    cardPlayed: false,
    cards: [],
    loadedFace: null, bonus: false, sprintPending: false,
    stealChoice: null, remainingMs: 48200, durationMs: 60000,
  },
  lastRoll: { playerId: 3, face: 6 },
  hand: ["loadedDice", "forcePush"],
  traps: [],
  deck: { remaining: 6, discarded: 1 },
  clock: { phase: "day", round: 4, roundsLeft: 2 },
};
const waiting = {
  ...game, status: "waiting", players: [player(3, 1, "red")], turn: null, lastRoll: null, hand: [], deck: null, clock: null,
};

check("l'exemple du contrat est lu tel quel", () => {
  assert.deepEqual(readGame(game), game);
  assert.deepEqual(readGame(waiting), waiting);
});

check("les champs inconnus sont ignorés, à tous les niveaux", () => {
  const extended = structuredClone(game);
  extended.night = true;
  extended.turn.traps = [1];
  extended.deck.order = ["forcePush"];
  extended.turn.movablePawns = [0, 1];
  extended.turn.moves[0].resisted = [];
  extended.turn.moves[0].captured[0].name = "Bob";
  extended.players[0].avatar = "x";
  extended.players[0].pawns[0].shield = 2;
  assert.deepEqual(readGame(extended), game);
});

check("partie à 2 ou 3 joueurs : lue, même avec une place vide entre deux", () => {
  const [red, , green, pink] = game.players;
  for (const players of [[red, green], [red, green, pink]]) {
    assert.deepEqual(readGame({ ...game, players }), { ...game, players });
  }
  // L'hôte n'est pas forcément le joueur de cette fenêtre.
  assert.equal(readGame({ ...game, you: 5, hand: [] }).hostId, 3);
});

check("joueur parti et partie relancée : lus", () => {
  const gone = { ...player(5, 3, "green"), rank: 2, left: true };
  const over = { ...game, status: "finished", turn: null, rematch: true, players: [{ ...game.players[0], rank: 1 }, gone] };
  assert.deepEqual(readGame(over), over);
});

check("un état hors contrat est refusé", () => {
  const change = (edit) => {
    const copy = structuredClone(game);
    edit(copy);
    return copy;
  };
  const broken = [
    null, [], "partie", {},
    change((g) => { g.version = "41"; }),
    change((g) => { g.status = "night"; }),
    change((g) => { g.you = 99; }),
    change((g) => { g.hostId = 99; }),
    change((g) => { delete g.hostId; }),
    change((g) => { g.players = g.players.slice(0, 1); }),
    change((g) => { g.turn = null; }),
    change((g) => { g.turn.playerId = 99; }),
    change((g) => { g.turn.step = "lancer"; }),
    change((g) => { g.turn.face = null; }),
    change((g) => { delete g.turn.moves; }),
    change((g) => { g.turn.moves = [0, 1]; }),
    change((g) => { g.turn.moves[0].pawn = 4; }),
    change((g) => { g.turn.moves[0].pawn = 1; }),
    change((g) => { g.turn.moves[0].to = null; }),
    change((g) => { g.turn.moves[0].to = 61; }),
    change((g) => { delete g.turn.moves[0].bounced; }),
    change((g) => { delete g.turn.moves[0].trot; }),
    change((g) => { g.turn.moves[0].trot = 1; }),
    change((g) => { delete g.turn.moves[0].jump; }),
    change((g) => { g.turn.moves[0].jump = null; }),
    change((g) => { delete g.players[0].pawns[0].shielded; }),
    change((g) => { g.players[0].pawns[0].shielded = 1; }),
    change((g) => { delete g.turn.moves[0].captured; }),
    change((g) => { g.turn.moves[0].captured = [2]; }),
    change((g) => { g.turn.moves[0].captured[0].pawn = 4; }),
    change((g) => { g.turn.step = "roll"; }),
    change((g) => { g.turn.remainingMs = -1; }),
    change((g) => { g.players[0].camp = "yellow"; }),
    change((g) => { g.players[1].camp = "red"; }),
    change((g) => { g.players[0].pawns.pop(); }),
    change((g) => { g.players[0].pawns[1].pawn = 0; }),
    change((g) => { g.players[0].pawns[0].progress = 61; }),
    change((g) => { delete g.players[0].pawns[0].progress; }),
    change((g) => { g.players[0].rank = 5; }),
    change((g) => { delete g.players[0].left; }),
    change((g) => { g.players[0].left = 1; }),
    change((g) => { delete g.rematch; }),
    change((g) => { g.rematch = null; }),
    change((g) => { g.players.push(player(7, 4, "pink")); }),
    change((g) => { g.lastRoll = { playerId: 3 }; }),
    change((g) => { delete g.players[1].handCount; }),
    change((g) => { g.players[1].handCount = 5; }),
    change((g) => { g.players[1].cursed = 1; }),
    change((g) => { delete g.hand; }),
    change((g) => { g.hand = ["loadedDice"]; }), // pas autant que mon nombre de cartes
    change((g) => { g.hand = ["loadedDice", 3]; }),
    change((g) => { g.deck = null; }), // partie en cours sans paquet
    change((g) => { g.deck.remaining = -1; }),
    change((g) => { delete g.deck.discarded; }),
    change((g) => { delete g.turn.cardPlayed; }),
    change((g) => { delete g.turn.cards; }),
    change((g) => { g.turn.loadedFace = 7; }),
    change((g) => { g.turn.bonus = null; }),
    change((g) => { delete g.turn.sprintPending; }),
  ];
  broken.forEach((value, index) => assert.throws(() => readGame(value), `cas ${index}`));
});

const moved = {
  type: "moved", version: 40, playerId: 3, pawn: 0, from: 6, to: 12, bounced: false, trot: true, jump: false,
  captured: [{ playerId: 4, pawn: 2 }], resisted: [{ playerId: 5, pawn: 1 }], arrived: false, extraRoll: true,
  shadow: false, hidden: false,
};

check("événements : les 9 types du contrat sont lus", () => {
  const events = [
    { type: "joined", version: 1, playerId: 3 },
    { type: "started", version: 4, playerId: 3 },
    { type: "rolled", version: 39, playerId: 3, face: 6, extraRoll: true, sixesInARow: 1, turnCancelled: false,
      noMovePossible: false, loaded: false, cursed: false },
    moved,
    { ...moved, from: 51, to: 51, bounced: true },
    { type: "timedOut", version: 41, playerId: 3 },
    { type: "finished", version: 42, playerId: 3, rank: 1 },
    { type: "gameOver", version: 43, playerId: 3 },
    { type: "left", version: 44, playerId: 4, name: "Bob", rank: 4 },
    { type: "left", version: 45, playerId: 99, name: "Parti", rank: null },
    { type: "rematch", version: 46, playerId: 3 },
  ];
  assert.deepEqual(readEvents(events), events);
});

check("événements inconnus ou mal formés : laissés de côté, sans erreur", () => {
  assert.deepEqual(readEvents([
    { type: "cardPlayed", version: 5, playerId: 3 },
    { type: "toString", version: 5, playerId: 3 },
    { ...moved, captured: null },
    { ...moved, to: null },
    { ...moved, bounced: undefined },
    { ...moved, bounced: 1 },
    { ...moved, trot: "oui" },
    { ...moved, trot: null },
    { ...moved, jump: "oui" },
    { ...moved, extraRoll: 1 },
    { ...moved, resisted: null },
    { ...moved, resisted: [{ playerId: 5 }] },
    { type: "finished", version: 5, playerId: 3, rank: 9 },
    { type: "left", version: 5, playerId: 3, rank: 4 },
    { type: "left", version: 5, playerId: 3, name: "", rank: 4 },
    { type: "left", version: 5, playerId: 3, name: "Bob" },
    { type: "left", version: 5, playerId: 3, name: "Bob", rank: 9 },
    null,
    { ...moved, magic: true },
  ]), [moved]);
  assert.throws(() => readEvents(null));
});

check("déplacement d'avant les traits des héros : ni trot, ni relance, personne ne résiste", () => {
  const { trot, jump, resisted, extraRoll, ...old } = moved;
  assert.deepEqual(readEvents([old]), [{ ...moved, trot: false, jump: false, resisted: [], extraRoll: false }]);
});

check("déplacement d'avant les pouvoirs : pas de saut", () => {
  const { jump, ...old } = { ...moved, jump: true };
  assert.deepEqual(readEvents([old]), [{ ...moved, jump: false }]);
  assert.deepEqual(readEvents([{ ...moved, jump: true }]), [{ ...moved, jump: true }]);
});

check("/state : rien de neuf, ou état complet", () => {
  assert.deepEqual(readState({ changed: false, version: 41 }), { changed: false });
  assert.deepEqual(readState({ changed: true, game, events: [moved] }), { changed: true, game, events: [moved] });
  for (const broken of [null, {}, { changed: "non" }, { changed: true }, { changed: true, game }]) {
    assert.throws(() => readState(broken));
  }
});

check("créer ou rejoindre : jeton, joueur et partie", () => {
  const entry = { token: "secret", playerId: 3, game: waiting, events: [] };
  assert.deepEqual(readEntry(entry), entry);
  assert.throws(() => readEntry({ ...entry, token: "" }));
  assert.throws(() => readEntry({ ...entry, playerId: null }));
});

check("erreurs du serveur : code, session perdue, corps illisible", () => {
  const stale = toApiError(409, { error: { code: "STALE_VERSION", message: "…", details: { currentVersion: 42 } } });
  assert.deepEqual([stale.status, stale.code, stale.details, stale.isSessionLost],
    [409, "STALE_VERSION", { currentVersion: 42 }, false]);
  assert.equal(toApiError(502, null).code, "HTTP_502");
  assert.equal(toApiError(401, { error: { code: "UNAUTHENTICATED", details: [] } }).isSessionLost, true);
  assert.equal(toApiError(404, { error: { code: "GAME_NOT_FOUND" } }).isSessionLost, true);
  // 404 ou 401 sans ces codes : panne passagère, la session est gardée.
  for (const [status, body] of [[404, {}], [404, null], [404, { error: { code: "NOT_FOUND" } }], [401, null]]) {
    assert.equal(toApiError(status, body).isSessionLost, false);
  }
});

check("messages d'une action : version périmée sans message, réseau et refus expliqués", () => {
  assert.equal(actionErrorMessage(new ApiError(409, "STALE_VERSION")), null);
  assert.equal(actionErrorMessage(new ApiError(403, "NOT_YOUR_TURN")), "Ce n'est plus votre tour.");
  assert.match(actionErrorMessage(new ServerUnreachableError("x")), /ne répond pas/);
  for (const error of [new ApiError(500, "INTERNAL_ERROR"), new ApiError(500, "toString"), new Error("x"), null]) {
    assert.match(actionErrorMessage(error), /problème/);
  }
});

check("messages du lancement : refus expliqués, partie déjà lancée sans message", () => {
  assert.equal(actionErrorMessage(new ApiError(403, "NOT_HOST")), "Seule la personne arrivée la première peut lancer la partie.");
  assert.equal(actionErrorMessage(new ApiError(409, "NOT_ENOUGH_PLAYERS")), "Il faut au moins 2 joueurs pour lancer la partie.");
  assert.equal(actionErrorMessage(new ApiError(409, "GAME_ALREADY_STARTED")), null);
});

check("messages de la relance : nouvelle partie complète, pseudo pris, partie pas finie", () => {
  const say = (code) => actionErrorMessage(new ApiError(409, code));
  assert.equal(say("GAME_FULL"), "La nouvelle partie est complète ou déjà commencée.");
  assert.match(say("NAME_TAKEN"), /^Votre pseudo est déjà pris dans la nouvelle partie\./);
  assert.equal(say("GAME_NOT_FINISHED"), "La partie n'est pas encore finie.");
});

check("messages d'entrée en partie : sous le bon champ", () => {
  const fieldsOf = (status, code, details) => Object.keys(entryErrorMessages(new ApiError(status, code, details)).fields);
  assert.deepEqual(fieldsOf(409, "NAME_TAKEN"), ["name"]);
  assert.deepEqual(fieldsOf(404, "GAME_NOT_FOUND"), ["code"]);
  assert.deepEqual(fieldsOf(409, "GAME_FULL"), ["code"]);
  assert.deepEqual(fieldsOf(422, "INVALID_REQUEST", { fields: ["name", "code", "autre"] }), ["name", "code"]);
  assert.ok(entryErrorMessages(new ApiError(422, "INVALID_REQUEST", {})).form);
  assert.ok(entryErrorMessages(new ServerUnreachableError("x")).form);
});

console.log(`\n${passed} vérifications réussies.`);
