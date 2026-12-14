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
import { readLastRoll, readRoll } from "../dice/rollResponse.js";
import { isBoolean, isId, isInteger, isObject } from "../utils/checks.js";

const LAST_PAWN = CHARACTERS.length - 1;
const isPawn = (value) => isInteger(value, 0, LAST_PAWN);
const isProgress = (value) => value === null || isInteger(value, 0, FINISH_PROGRESS);
const isRank = (value) => isInteger(value, 1, MAX_PLAYERS);
const isText = (value) => typeof value === "string" && value.length > 0;
const isDuration = (value) => Number.isFinite(value) && value >= 0;
const isKnown = (list, id) => list.some((item) => item.id === id);
const areDistinct = (values) => new Set(values).size === values.length;

function expect(condition, what) {
  if (!condition) throw new Error(`Réponse hors contrat (docs/api.md) : ${what}.`);
}

function readPawn(pawn) {
  expect(isObject(pawn) && isPawn(pawn.pawn) && isKnown(CHARACTERS, pawn.character)
    && isProgress(pawn.progress), "personnage");
  return { pawn: pawn.pawn, character: pawn.character, progress: pawn.progress };
}

function readPlayer(player) {
  expect(isObject(player) && isId(player.id) && isInteger(player.seat, 1, MAX_PLAYERS)
    && isKnown(CAMPS, player.camp) && isText(player.name)
    && (player.rank === null || isRank(player.rank)) && isBoolean(player.left) && Array.isArray(player.pawns), "joueur");
  const pawns = player.pawns.map(readPawn);
  expect(pawns.length === CHARACTERS.length && areDistinct(pawns.map(({ pawn }) => pawn)),
    "personnages d'un joueur");
  const { id, seat, camp, name, rank, left } = player;
  return { id, seat, camp, name, rank, left, pawns };
}

function readTurn(turn, playerIds) {
  expect(isObject(turn) && playerIds.includes(turn.playerId) && TURN_STEPS.includes(turn.step)
    && isInteger(turn.sixesInARow, 0, MAX_SIXES_IN_A_ROW)
    && Array.isArray(turn.movablePawns) && turn.movablePawns.every(isPawn)
    && isDuration(turn.remainingMs) && isDuration(turn.durationMs) && turn.durationMs > 0, "tour");
  expect(isInteger(turn.face, 1, DICE_FACES) || (turn.face === null && turn.step !== "move"),
    "face à jouer");
  const { playerId, step, face, sixesInARow, movablePawns, remainingMs, durationMs } = turn;
  return { playerId, step, face, sixesInARow, movablePawns: [...movablePawns], remainingMs, durationMs };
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
  const turn = game.turn === null ? null : readTurn(game.turn, ids);
  expect((game.status === "playing") === (turn !== null), "tour selon le statut");
  const { id, code, status, version, you, hostId, rematch } = game;
  return {
    id, code, status, version, you, hostId, rematch, players, turn, lastRoll: readLastRoll(game.lastRoll),
  };
}

const isCapture = (item) => isObject(item) && isId(item.playerId) && isPawn(item.pawn);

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
  moved: ({ pawn, from, to, bounced, captured, arrived }) => {
    const valid = isPawn(pawn) && isProgress(from) && isInteger(to, 0, FINISH_PROGRESS)
      && isBoolean(bounced) && isBoolean(arrived)
      && Array.isArray(captured) && captured.every(isCapture);
    if (!valid) return null;
    return { pawn, from, to, bounced, arrived, captured: captured.map((item) => ({ playerId: item.playerId, pawn: item.pawn })) };
  },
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
