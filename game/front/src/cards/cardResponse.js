// Lecture des cartes envoyées par le serveur (docs/api.md : `hand`, `deck`,
// `players[].handCount`, `players[].cursed`, champs de cartes de `turn` (dont les cases
// d'un piège, lues par traps/trapResponse.js), événements
// `cardDrawn`, `cardPlayed`, `deckShuffled`, `bonusTurn`). Module pur, vérifié par
// cardResponse.check.js. Ce qu'il faut lire pour chaque carte vient de cardList.js
// (`choice`). Une carte que l'écran ne connaît pas est laissée de côté dans les
// choix et les événements, sans refuser la réponse.

import { DICE_FACES, HAND_MAX, HOME_FRONT } from "../config/constants.js";
import {
  areDistinct, arePawnRefs, expect, isPawnRef, readPawnRef, readPawnRefs,
} from "../api/readHelpers.js";
import { isBoolean, isId, isInteger, isObject } from "../utils/checks.js";
import { readSquares } from "../traps/trapResponse.js";
import { findCard } from "./cardList.js";

const isFace = (value) => isInteger(value, 1, DICE_FACES);
const isOnCircuit = (value) => isInteger(value, 0, HOME_FRONT);
const isCardName = (value) => typeof value === "string" && value.length > 0;
const hasKnownCard = (item) => findCard(item.card) !== undefined;

/** Champs de cartes d'un joueur : nombre de cartes en main, Lancer maudit qui l'attend. */
export function readPlayerCards({ handCount, cursed }) {
  expect(isInteger(handCount, 0, HAND_MAX) && isBoolean(cursed), "cartes d'un joueur");
  return { handCount, cursed };
}

/** Ma main (`hand`) : autant de cartes que mon `handCount`. */
export function readHand(hand, handCount) {
  expect(Array.isArray(hand) && hand.every(isCardName) && hand.length === handCount, "main");
  return [...hand];
}

/** Paquet Jour : null seulement hors d'une partie en cours. */
export function readDeck(deck, status) {
  if (deck === null && status !== "playing") return null;
  expect(isObject(deck) && isInteger(deck.remaining, 0) && isInteger(deck.discarded, 0), "paquet");
  return { remaining: deck.remaining, discarded: deck.discarded };
}

// Cible d'une carte jouable, selon ce qu'il faut choisir.
const TARGET_READERS = Object.freeze({
  player: (target, playerIds) => {
    expect(isObject(target) && playerIds.includes(target.playerId), "cible d'une carte");
    return { playerId: target.playerId };
  },
  pawn: (target, playerIds) => {
    expect(isPawnRef(target) && playerIds.includes(target.playerId) && isOnCircuit(target.targetTo)
      && arePawnRefs(target.captured) && arePawnRefs(target.resisted), "cible d'une carte");
    return {
      ...readPawnRef(target), targetTo: target.targetTo,
      captured: readPawnRefs(target.captured), resisted: readPawnRefs(target.resisted),
    };
  },
});

/** Une carte jouable maintenant, avec ses faces, ses cibles ou ses cases ; null : aucune case. */
function readPlayable(item, playerIds) {
  const { choice } = findCard(item.card);
  if (choice === "none") return { card: item.card };
  if (choice === "square") {
    const squares = readSquares(item.squares);
    return squares && { card: item.card, squares };
  }
  if (choice === "face") {
    expect(Array.isArray(item.faces) && item.faces.length > 0 && item.faces.every(isFace)
      && areDistinct(item.faces), "faces d'une carte");
    return { card: item.card, faces: [...item.faces] };
  }
  expect(Array.isArray(item.targets) && item.targets.length > 0, "cibles d'une carte");
  const targets = item.targets.map((target) => TARGET_READERS[choice](target, playerIds));
  expect(areDistinct(targets.map(({ playerId, pawn }) => `${playerId}:${pawn}`)), "cibles d'une carte");
  return { card: item.card, targets };
}

/**
 * Champs de cartes du tour.
 * @param {object} turn `turn` reçu
 * @param {{playerIds: number[], isMine: boolean, hand: string[]}} context isMine : c'est mon tour
 */
export function readTurnCards(turn, { playerIds, isMine, hand }) {
  const { cardPlayed, cards, loadedFace, bonus, sprintPending } = turn;
  expect(isBoolean(cardPlayed) && (loadedFace === null || isFace(loadedFace))
    && isBoolean(bonus) && isBoolean(sprintPending)
    && Array.isArray(cards) && cards.every((item) => isObject(item) && isCardName(item.card)), "cartes du tour");
  const playable = cards.filter(hasKnownCard).map((item) => readPlayable(item, playerIds)).filter(Boolean);
  const names = playable.map(({ card }) => card);
  expect(areDistinct(names) && names.every((name) => hand.includes(name)), "cartes jouables");
  // Proposées seulement à moi, avant mon premier lancer, si je n'ai pas encore joué de carte.
  expect(playable.length === 0 || (isMine && turn.step === "roll" && !cardPlayed), "cartes jouables");
  return { cardPlayed, cards: playable, loadedFace, bonus, sprintPending };
}

// Champs propres à chaque carte jouée (événement `cardPlayed`), selon ce qu'il faut choisir.
const PLAYED_READERS = Object.freeze({
  none: () => ({}),
  face: ({ face }) => (isFace(face) ? { face } : null),
  player: ({ target }) => (isObject(target) && isId(target.playerId) ? { target: { playerId: target.playerId } } : null),
  pawn: ({ target, targetFrom, targetTo, captured, resisted }) => {
    const valid = isPawnRef(target) && isOnCircuit(targetFrom) && isOnCircuit(targetTo)
      && arePawnRefs(captured) && arePawnRefs(resisted);
    if (!valid) return null;
    return {
      target: readPawnRef(target), targetFrom, targetTo,
      captured: readPawnRefs(captured), resisted: readPawnRefs(resisted),
    };
  },
});

/** Lecteurs des événements de cartes, à joindre à ceux de api/responses.js. */
export const CARD_EVENT_READERS = Object.freeze({
  // `cards` : les cartes piochées, pour celui qui pioche seulement ; null pour les autres.
  cardDrawn: ({ count, cards, reason }) => {
    const valid = isInteger(count, 1, HAND_MAX) && isCardName(reason)
      && (cards === null || (Array.isArray(cards) && cards.length === count && cards.every(isCardName)));
    return valid ? { count, cards: cards && [...cards], reason } : null;
  },
  // Un piège posé n'est jamais un `cardPlayed` (voir `trapSet`).
  cardPlayed: (event) => {
    const card = findCard(event.card);
    const fields = card && Object.hasOwn(PLAYED_READERS, card.choice) ? PLAYED_READERS[card.choice](event) : null;
    return fields ? { card: card.id, ...fields } : null;
  },
  deckShuffled: ({ count }) => (isInteger(count, 1) ? { count } : null),
  bonusTurn: () => ({}),
});
