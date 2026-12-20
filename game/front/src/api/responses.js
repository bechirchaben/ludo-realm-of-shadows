// Lecture des réponses du serveur (docs/api.md) : module pur. Vérifie la forme
// de chaque réponse et n'en garde que les champs connus. Un champ ou un type
// d'événement ajouté plus tard par le serveur est ignoré, pas refusé.

import {
  CAMPS,
  CHARACTERS,
  CODE_LENGTH,
  DICE_FACES,
  FINISH_PROGRESS,
  GAME_STATUSES,
  MAX_PLAYERS,
  MAX_SIXES_IN_A_ROW,
  MIN_PLAYERS,
  TURN_STEPS,
} from "../config/constants.js";
import { CARD_EVENT_READERS, readDeck, readHand, readPlayerCards, readTurnCards } from "../cards/cardResponse.js";
import { readLastRoll, readRoll } from "../dice/rollResponse.js";
import { readPowerEvent, readPowers } from "../powers/powerResponse.js";
import { NIGHT_EVENT_READERS, readClock, readHidden } from "../night/nightResponse.js";
import { readCooldown } from "../powers/cooldown.js";
import { readStealChoice, STEAL_EVENT_READERS } from "../steal/stealResponse.js";
import { readSkipNext, readTraps, TRAP_EVENT_READERS } from "../traps/trapResponse.js";
import { isBoolean, isId, isInteger, isObject } from "../utils/checks.js";
import { areDistinct, arePawnRefs, expect, isPawn, readPawnRefs } from "./readHelpers.js";

const isProgress = (value) => value === null || isInteger(value, 0, FINISH_PROGRESS);
const isRank = (value) => isInteger(value, 1, MAX_PLAYERS);
const isText = (value) => typeof value === "string" && value.length > 0;
const isDuration = (value) => Number.isFinite(value) && value >= 0;
const isKnown = (list, id) => list.some((item) => item.id === id);

/**
 * Personnage ; `shielded` : protégé par la Protection arcanique d'un Mage (règle 15) ;
 * `hidden` : adversaire caché par la nuit, sur le circuit ou dans son couloir (règle 31),
 * sans position ni protection connues ; `cooldown` : tours avant de pouvoir réutiliser son
 * pouvoir (règle 38, absent : 0), visible de tous, même pour un héros caché.
 */
function readPawn(pawn) {
  expect(isObject(pawn) && isPawn(pawn.pawn) && isKnown(CHARACTERS, pawn.character)
    && isProgress(pawn.progress) && isBoolean(pawn.shielded), "personnage");
  const hidden = readHidden(pawn.hidden);
  expect(!hidden || (pawn.progress === null && !pawn.shielded), "personnage caché");
  return {
    pawn: pawn.pawn, character: pawn.character, progress: pawn.progress, shielded: pawn.shielded, hidden,
    cooldown: readCooldown(pawn.cooldown),
  };
}

function readPlayer(player) {
  expect(isObject(player) && isId(player.id) && isInteger(player.seat, 1, MAX_PLAYERS)
    && isKnown(CAMPS, player.camp) && isText(player.name)
    && (player.rank === null || isRank(player.rank)) && isBoolean(player.left) && Array.isArray(player.pawns), "joueur");
  const pawns = player.pawns.map(readPawn);
  expect(pawns.length === CHARACTERS.length && areDistinct(pawns.map(({ pawn }) => pawn)),
    "personnages d'un joueur");
  const { id, seat, camp, name, rank, left } = player;
  return { id, seat, camp, name, rank, left, pawns, ...readPlayerCards(player), ...readSkipNext(player) };
}

/**
 * Déplacement permis : l'écran montre cet aperçu, il ne calcule pas les règles.
 * `jump` : le Cheval utilise son Saut d'obstacle, donc le pouvoir du tour ;
 * `shadow` : le Voleur avance de 2 cases de plus, la nuit (absent : faux).
 */
function readMove(move) {
  const { pawn, to, bounced, trot, shadow = false, jump, captured } = move ?? {};
  expect(isObject(move) && isPawn(pawn) && isInteger(to, 0, FINISH_PROGRESS)
    && [bounced, trot, shadow, jump].every(isBoolean) && arePawnRefs(captured), "déplacement permis");
  return { pawn, to, bounced, trot, shadow, jump, captured: readPawnRefs(captured) };
}

/**
 * @param {object} turn `turn` reçu
 * @param {number[]} playerIds joueurs de la partie
 * @param {{you: number, hand: string[]}} mine ce qui permet de vérifier les cartes jouables
 */
function readTurn(turn, playerIds, { you, hand }) {
  expect(isObject(turn) && playerIds.includes(turn.playerId) && TURN_STEPS.includes(turn.step)
    && isInteger(turn.sixesInARow, 0, MAX_SIXES_IN_A_ROW)
    && Array.isArray(turn.moves) && isBoolean(turn.powerUsed)
    && isDuration(turn.remainingMs) && isDuration(turn.durationMs) && turn.durationMs > 0, "tour");
  const moves = turn.moves.map(readMove);
  expect(areDistinct(moves.map(({ pawn }) => pawn)) && (turn.step === "move" || moves.length === 0),
    "déplacements permis");
  expect(isInteger(turn.face, 1, DICE_FACES) || (turn.face === null && turn.step !== "move"),
    "face à jouer");
  // Pouvoirs proposés seulement avant le lancer, et si celui du tour est libre.
  const powers = readPowers(turn.powers, playerIds);
  expect(powers.length === 0 || (turn.step === "roll" && !turn.powerUsed), "pouvoirs du tour");
  const isMine = turn.playerId === you;
  const cards = readTurnCards(turn, { playerIds, isMine, hand });
  // Vol à la main pleine (règle 39) : le choix attend, rien d'autre n'est proposé.
  const stealChoice = readStealChoice(turn.stealChoice, { isMine, step: turn.step, offers: powers.length + cards.cards.length });
  const { playerId, step, face, sixesInARow, powerUsed, remainingMs, durationMs } = turn;
  return { playerId, step, face, sixesInARow, moves, powerUsed, powers, ...cards, stealChoice, remainingMs, durationMs };
}

/** Lit l'état d'une partie. @throws {Error} si la forme est incorrecte */
export function readGame(game) {
  expect(isObject(game) && isId(game.id) && isText(game.code) && game.code.length === CODE_LENGTH
    && GAME_STATUSES.includes(game.status) && isInteger(game.version, 0)
    && isBoolean(game.rematch) && Array.isArray(game.players), "partie");
  const players = game.players.map(readPlayer).sort((a, b) => a.seat - b.seat);
  const ids = players.map((player) => player.id);
  expect(players.length <= MAX_PLAYERS && areDistinct(ids) && ids.includes(game.you)
    && areDistinct(players.map((player) => player.camp)), "liste des joueurs");
  // Seule la salle d'attente peut avoir un joueur unique.
  expect(game.status === "waiting" || players.length >= MIN_PLAYERS, "nombre de joueurs");
  expect(ids.includes(game.hostId), "hôte");
  // Ma main : seulement mes cartes, autant que mon nombre de cartes (information cachée).
  const hand = readHand(game.hand, players.find((player) => player.id === game.you).handCount);
  const turn = game.turn === null ? null : readTurn(game.turn, ids, { you: game.you, hand });
  expect((game.status === "playing") === (turn !== null), "tour selon le statut");
  const { id, code, status, version, you, hostId, rematch } = game;
  return {
    id, code, status, version, you, hostId, rematch, players, turn, lastRoll: readLastRoll(game.lastRoll),
    hand, traps: readTraps(game.traps), deck: readDeck(game.deck, status), clock: readClock(game.clock),
  };
}

// Les événements d'avant les traits des héros n'ont ni trot, ni extraRoll, ni resisted ;
// ceux d'avant les pouvoirs n'ont pas jump ; ceux d'avant la nuit n'ont ni shadow ni hidden.
function readMoved({
  pawn, from, to, bounced, trot = false, shadow = false, jump = false, captured, resisted = [], arrived,
  extraRoll = false, hidden = false,
}) {
  const valid = isPawn(pawn) && isProgress(from) && isInteger(to, 0, FINISH_PROGRESS)
    && [bounced, trot, shadow, jump, arrived, extraRoll, hidden].every(isBoolean)
    && arePawnRefs(captured) && arePawnRefs(resisted);
  if (!valid) return null;
  return {
    pawn, from, to, bounced, trot, shadow, jump, arrived, extraRoll, hidden: false,
    captured: readPawnRefs(captured), resisted: readPawnRefs(resisted),
  };
}

/**
 * Déplacement d'un adversaire caché par la nuit (règle 33) : ni personnage, ni trajet,
 * sauf s'il arrive (`pawn` et `to` 60 sont alors donnés). Les captures restent dites.
 */
function readHiddenMove({ pawn, from, to, captured, resisted = [], arrived, extraRoll = false }) {
  const where = arrived === true ? isPawn(pawn) && to === FINISH_PROGRESS : pawn === null && to === null;
  const valid = where && from === null && isBoolean(arrived) && isBoolean(extraRoll)
    && arePawnRefs(captured) && arePawnRefs(resisted);
  if (!valid) return null;
  return {
    pawn, from, to, bounced: false, trot: false, shadow: false, jump: false, arrived, extraRoll, hidden: true,
    captured: readPawnRefs(captured), resisted: readPawnRefs(resisted),
  };
}

// Champs propres à chaque type d'événement ; null = événement mal formé.
const EVENT_READERS = Object.freeze({
  joined: () => ({}),
  started: () => ({}),
  timedOut: () => ({}),
  gameOver: () => ({}),
  rematch: () => ({}),
  rolled: readRoll,
  finished: ({ rank }) => (isRank(rank) ? { rank } : null),
  // Le nom est dans l'événement : parti de la salle d'attente, le joueur n'est plus
  // dans `players`, et il n'a pas de rang.
  left: ({ name, rank }) => (isText(name) && (rank === null || isRank(rank)) ? { name, rank } : null),
  moved: (event) => (event.hidden === true ? readHiddenMove(event) : readMoved(event)),
  powerUsed: readPowerEvent,
  ...CARD_EVENT_READERS,
  ...TRAP_EVENT_READERS,
  ...NIGHT_EVENT_READERS,
  ...STEAL_EVENT_READERS,
});

/**
 * Lit les événements. Ils ne servent qu'aux animations et aux messages : un
 * événement inconnu ou mal formé est laissé de côté, `game` reste la vérité.
 */
export function readEvents(events) {
  expect(Array.isArray(events), "liste des événements");
  return events.flatMap((event) => {
    const known = isObject(event) && typeof event.type === "string"
      && Object.hasOwn(EVENT_READERS, event.type)
      && isInteger(event.version, 0) && isId(event.playerId);
    const fields = known ? EVENT_READERS[event.type](event) : null;
    return fields
      ? [{ type: event.type, version: event.version, playerId: event.playerId, ...fields }]
      : [];
  });
}

/** Réponse de /state et de /actions. */
export function readState(response) {
  expect(isObject(response) && isBoolean(response.changed), "état");
  if (!response.changed) return { changed: false };
  return { changed: true, game: readGame(response.game), events: readEvents(response.events) };
}

/** Réponse à la création ou à l'arrivée dans une partie. */
export function readEntry(response) {
  expect(isObject(response) && isText(response.token) && isId(response.playerId), "entrée en partie");
  return {
    token: response.token,
    playerId: response.playerId,
    game: readGame(response.game),
    events: readEvents(response.events),
  };
}
