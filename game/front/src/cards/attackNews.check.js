// Contrôle des attaques reçues : lesquelles retenir, quand les montrer, la mémoire
// « déjà montrée » et les phrases de la fenêtre, sans navigateur ni serveur.
//   node game/front/src/cards/attackNews.check.js

import assert from "node:assert/strict";
import { createGameStore } from "../game/gameStore.js";
import {
  EMPTY_MEMORY, attackId, describeAttack, isAttackOnMe, isTrapOnMe, noteAttacks, readMemory, takeAttacks, takeTrap,
} from "./attackNews.js";
import { createCardNews } from "./cardNews.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const IDS = ["horse", "knight", "mage", "thief"];
const player = (id, name, progress) => ({
  id, name, pawns: IDS.map((character, pawn) => ({ pawn, character, progress: progress[pawn] })),
});
const N = null;
// Alice (moi, 1), Bob (2), Chloé (3). C'est le tour de `turnOf`.
const game = (turnOf, you = 1) => ({
  you,
  players: [player(1, "Alice", [N, 20, 30, 40]), player(2, "Bob", [7, N, 18, 22]), player(3, "Chloé", [N, 16, N, 12])],
  turn: { playerId: turnOf, step: "roll" },
});
const curse = (by, on, version) => ({ type: "cardPlayed", version, playerId: by, card: "cursedRoll", target: { playerId: on } });
const push = (by, on, pawn, version, captured = []) => ({
  type: "cardPlayed", version, playerId: by, card: "forcePush", target: { playerId: on, pawn },
  targetFrom: 30, targetTo: 28, captured, resisted: [],
});
const steal = (by, on, version, stolen) => ({
  type: "powerUsed", version, playerId: by, power: "steal", pawn: 3, target: { playerId: on, pawn: 2 }, stolen,
});
const rolled = (by, version) => ({ type: "rolled", version, playerId: by, face: 3 });
// Le Mage (2) de `on` tombe dans un piège de `owner`.
const trap = (on, owner, version, card = "pitTrap") => ({
  type: "trapTriggered", version, playerId: on, ownerId: owner, card, square: 30, pawn: 2,
  from: 30, to: card === "pitTrap" ? 30 : 25, turnLost: card === "pitTrap",
});

check("une attaque contre moi seulement : jamais pour l'attaquant ni pour les autres", () => {
  assert.equal(isAttackOnMe(curse(2, 1, 10), 1), true);
  assert.equal(isAttackOnMe(curse(2, 1, 10), 2), false, "l'attaquant");
  assert.equal(isAttackOnMe(curse(2, 1, 10), 3), false, "un autre joueur");
  assert.equal(isAttackOnMe(curse(1, 1, 10), 1), false, "jamais soi-même");
  assert.equal(isAttackOnMe(push(3, 1, 2, 11), 1), true);
  assert.equal(isAttackOnMe(steal(2, 1, 12, "doubleSprint"), 1), true);
  assert.equal(isAttackOnMe({ ...steal(2, 1, 12, null), power: "shieldBash" }, 1), false, "pouvoir sans carte");
  assert.equal(isAttackOnMe({ type: "cardPlayed", version: 9, playerId: 2, card: "loadedDice", face: 4 }, 1), false);
  assert.equal(isAttackOnMe(rolled(2, 13), 1), false);
});

check("retenir : dans l'ordre, une seule fois, et rien de ce qui est déjà montré", () => {
  let memory = noteAttacks(EMPTY_MEMORY, [curse(2, 1, 10), rolled(2, 11), push(3, 1, 2, 14)], 1);
  assert.deepEqual(memory.pending.map(attackId), ["10:cardPlayed", "14:cardPlayed"]);
  assert.equal(noteAttacks(memory, [curse(2, 1, 10)], 1), memory, "déjà en attente");
  assert.equal(noteAttacks({ pending: [], shown: ["10:cardPlayed"] }, [curse(2, 1, 10)], 1).pending.length, 0);
  memory = noteAttacks(memory, [curse(2, 3, 15)], 1);
  assert.equal(memory.pending.length, 2, "attaque contre Chloé : ignorée");
});

check("mon tour passé (lancer ou temps écoulé) : les attaques plus anciennes sont dépassées", () => {
  const memory = noteAttacks(EMPTY_MEMORY, [curse(2, 1, 10), rolled(1, 12), steal(3, 1, 15, "loadedDice")], 1);
  assert.deepEqual(memory.pending.map(attackId), ["15:powerUsed"]);
  assert.deepEqual(memory.shown, ["10:cardPlayed"]);
  const timedOut = noteAttacks(memory, [{ type: "timedOut", version: 16, playerId: 1 }], 1);
  assert.deepEqual([timedOut.pending, timedOut.shown], [[], ["10:cardPlayed", "15:powerUsed"]]);
});

check("montrer : au début de mon tour seulement, puis plus jamais", () => {
  const memory = noteAttacks(EMPTY_MEMORY, [curse(2, 1, 10)], 1);
  assert.equal(takeAttacks(memory, game(2)).attacks.length, 0, "tour de Bob");
  const { attacks, memory: after } = takeAttacks(memory, game(1));
  assert.deepEqual(attacks.map(attackId), ["10:cardPlayed"]);
  assert.deepEqual(after, { pending: [], shown: ["10:cardPlayed"] });
  assert.equal(takeAttacks(after, game(1)).attacks.length, 0);
  assert.equal(noteAttacks(after, [curse(2, 1, 10)], 1).pending.length, 0, "resynchronisation");
});

check("mémoire de l'onglet : lue avec prudence, limitée en taille", () => {
  assert.equal(readMemory(null, 1), EMPTY_MEMORY);
  assert.equal(readMemory("{abîmé", 1), EMPTY_MEMORY);
  assert.equal(readMemory('{"pending":[],"shown":[3]}', 1), EMPTY_MEMORY);
  assert.deepEqual(readMemory('{"pending":[1],"shown":[]}', 1), EMPTY_MEMORY, "élément abîmé : retiré");
  assert.deepEqual(readMemory('{"pending":[],"shown":["3:cardPlayed"]}', 1), { pending: [], shown: ["3:cardPlayed"] });
  // Gardées : seulement les attaques contre moi, complètes.
  const kept = [curse(2, 1, 10), curse(2, 3, 11), { type: "cardPlayed", version: 12, playerId: 2, card: "zzz", target: { playerId: 1 } },
    { ...push(3, 1, 2, 13), captured: undefined }, push(3, 1, 2, 14), { type: "cardPlayed", version: 15, playerId: 2, card: "cursedRoll", target: 1 }];
  assert.deepEqual(readMemory(JSON.stringify({ pending: kept, shown: [] }), 1).pending.map(attackId), ["10:cardPlayed", "14:cardPlayed"]);
  const many = Array.from({ length: 60 }, (_, index) => curse(2, 1, index + 1));
  const { memory } = takeAttacks(noteAttacks(EMPTY_MEMORY, many, 1), game(1));
  assert.equal(memory.shown.length, 50);
  assert.equal(memory.shown.at(-1), "60:cardPlayed");
});

check("phrases : qui, quoi, l'effet et sa durée, la capture, la carte volée", () => {
  const seen = game(1);
  assert.deepEqual(describeAttack(curse(2, 1, 10), seen), {
    id: "10:cardPlayed",
    kind: "attack",
    icon: "cursedRoll",
    name: "Lancer maudit",
    text: "Bob vous a lancé un Lancer maudit\u00a0: votre prochain lancer sera divisé par 2 "
      + "(arrondi en dessous, au moins 1). Un Dé pipé l'annule.",
  });
  assert.equal(describeAttack(push(3, 1, 2, 11, [{ playerId: 2, pawn: 2 }]), seen).text,
    "Chloé a repoussé votre Mage de 2 cases avec une Poussée de force. "
    + "Capture : le Mage de Bob, retour à l'écurie.");
  const stolen = describeAttack(steal(2, 1, 12, "doubleSprint"), seen);
  assert.deepEqual([stolen.icon, stolen.name, stolen.text],
    ["thief", "Vol à la tire", "Le Voleur de Bob vous a volé la carte Sprint double (Vol à la tire)."]);
  const silent = describeAttack({ ...curse(2, 1, 16), card: "futureAttack" }, seen);
  assert.deepEqual([silent.icon, silent.text], ["moon", "Bob a joué carte inconnue contre vous."], "carte sans phrase : texte de repli");
  const unknown = describeAttack(steal(2, 1, 12, null), seen);
  assert.deepEqual([unknown.icon, unknown.text], ["thief", "Le Voleur de Bob vous a volé une carte (Vol à la tire)."]);
});

check("nouvelles : ma pioche seulement, et la fenêtre une seule fois même après un rechargement", () => {
  const saved = { text: null };
  const open = () => {
    const store = createGameStore();
    const news = createCardNews({ store, load: () => saved.text, save: (text) => { saved.text = text; } });
    return { store, news };
  };
  const first = open();
  first.news.report({ type: "cardDrawn", version: 4, playerId: 2, count: 1, cards: null }, game(2));
  assert.equal(first.store.getState().drawn, null, "pioche de Bob");
  first.news.report({ type: "cardDrawn", version: 4, playerId: 2, count: 1, cards: ["loadedDice"] }, game(2));
  assert.equal(first.store.getState().drawn, null, "pioche de Bob, même nommée");
  first.news.report({ type: "cardDrawn", version: 5, playerId: 1, count: 2, cards: ["loadedDice", "forcePush"] }, game(1));
  assert.deepEqual(first.store.getState().drawn, { count: 2, version: 5 });

  first.news.report(curse(2, 1, 10), game(2));
  first.news.settle(game(2));
  assert.equal(first.store.getState().attackNews, null, "pas encore mon tour");
  const reloaded = open(); // la page est rechargée avant mon tour
  reloaded.news.settle(game(1));
  assert.deepEqual(reloaded.store.getState().attackNews.attacks.map(attackId), ["10:cardPlayed"]);
  const again = open(); // rechargée encore, ou état complet redemandé
  again.news.report(curse(2, 1, 10), game(1));
  again.news.settle(game(1));
  assert.equal(again.store.getState().attackNews, null);

  const blocked = createCardNews({
    store: createGameStore(), load: () => { throw new Error("bloqué"); }, save: () => { throw new Error("plein"); },
  });
  blocked.report(curse(2, 1, 20), game(2));
  blocked.settle(game(1)); // sans erreur
});

check("piège sur moi : montré tout de suite, une seule fois, jamais aux autres ni gardé pour plus tard", () => {
  assert.equal(isTrapOnMe(trap(1, 2, 20), 1), true);
  assert.equal(isTrapOnMe(trap(1, 2, 20), 2), false, "le poseur");
  assert.equal(isTrapOnMe(trap(3, 2, 20), 1), false, "un autre joueur");
  assert.equal(isAttackOnMe(trap(1, 2, 20), 1), false, "pas en attente du début de mon tour");
  const memory = takeTrap(EMPTY_MEMORY, trap(1, 2, 20), 1);
  assert.deepEqual(memory.shown, ["20:trapTriggered"]);
  assert.equal(takeTrap(memory, trap(1, 2, 20), 1), null, "déjà montré");
  assert.equal(takeTrap(EMPTY_MEMORY, trap(3, 2, 20), 1), null);
  assert.equal(noteAttacks(EMPTY_MEMORY, [trap(1, 2, 20)], 1), EMPTY_MEMORY);
});

check("piège sur moi : la carte piège, qui l'a posé et l'effet", () => {
  assert.deepEqual(describeAttack(trap(1, 2, 20), game(1)), {
    id: "20:trapTriggered",
    kind: "trap",
    icon: "pitTrap",
    name: "Fosse piégée",
    text: "Votre Mage est tombé dans la Fosse piégée de Bob\u00a0: votre tour s'arrête et votre prochain tour sera sauté.",
  });
  assert.equal(describeAttack(trap(1, 3, 21, "spikeTrap"), game(1)).text,
    "Votre Mage est tombé sur la Case à pics de Chloé\u00a0: il recule de 5 cases.");
});

// Nouvelles d'un piège : la fenêtre tout de suite, et l'animation attend « J'ai compris ».
const store = createGameStore();
const news = createCardNews({ store, load: () => null, save: () => {} });
news.report(trap(3, 1, 30), game(3));
assert.equal(store.getState().attackNews, null, "piège tombé sur Chloé : rien pour moi");
const controller = new AbortController();
let isRead = false;
const reading = news.readTrap(trap(1, 2, 31), game(1), controller.signal).then(() => { isRead = true; });
assert.equal(store.getState().attackNews.now, true);
assert.deepEqual(store.getState().attackNews.attacks.map(attackId), ["31:trapTriggered"]);
await Promise.resolve();
assert.equal(isRead, false, "attend la fermeture de la fenêtre");
news.report(trap(1, 2, 31), game(1)); // raconté ensuite : pas une seconde fois
store.setState({ attackNews: null }); // « J'ai compris »
await reading;
assert.equal(isRead, true);
await news.readTrap(trap(1, 2, 31), game(1), controller.signal); // déjà montré : n'attend pas
news.report(trap(1, 2, 32, "spikeTrap"), game(1)); // sans animation : ouverte sans attendre
assert.deepEqual(store.getState().attackNews.attacks.map(attackId), ["32:trapTriggered"]);
const aborted = new AbortController();
const waiting = news.readTrap(trap(1, 2, 33), game(1), aborted.signal);
aborted.abort(); // onglet caché : l'animation n'attend plus
await waiting;
passed += 1;
console.log("OK  nouvelles d'un piège : fenêtre tout de suite, le recul attend « J'ai compris »");

console.log(`\n${passed} vérifications réussies.`);
