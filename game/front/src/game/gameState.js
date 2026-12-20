// Lectures simples de l'état envoyé par le serveur (`game`, docs/api.md).
// Module pur : il ne décide d'aucune règle, il répond à des questions comme
// « est-ce mon tour ? » à partir de ce que le serveur a écrit.

import { MIN_PLAYERS } from "../config/constants.js";

export const findPlayer = (game, playerId) =>
  game.players.find((player) => player.id === playerId) ?? null;

export const me = (game) => findPlayer(game, game.you);

export const activePlayer = (game) => (game.turn ? findPlayer(game, game.turn.playerId) : null);

/** Vrai si je suis l'hôte, le joueur présent arrivé le premier : moi seul peux la lancer. */
export const isHost = (game) => game.hostId === game.you;

/** Vrai si je peux lancer la partie maintenant. */
export const canStart = (game) =>
  game.status === "waiting" && isHost(game) && game.players.length >= MIN_PLAYERS;

export const isMyTurn = (game) => game.turn !== null && game.turn.playerId === game.you;

/**
 * Vrai si le serveur attend MON lancer de dé : pas tant qu'une carte volée attend mon
 * choix (`turn.stealChoice`, règle 39).
 */
export const canRoll = (game) => isMyTurn(game) && game.turn.step === "roll" && !game.turn.stealChoice;

/** Déplacements que le serveur me permet maintenant (`turn.moves`), sinon liste vide. */
export const playableMoves = (game) =>
  isMyTurn(game) && game.turn.step === "move" ? game.turn.moves : [];

export const pawnOf = (player, pawnNumber) =>
  player.pawns.find((pawn) => pawn.pawn === pawnNumber) ?? null;

/** Joueurs classés, du premier au dernier. */
export const ranking = (game) =>
  game.players.filter((player) => player.rank !== null).sort((a, b) => a.rank - b.rank);

export const winner = (game) => game.players.find((player) => player.rank === 1) ?? null;
