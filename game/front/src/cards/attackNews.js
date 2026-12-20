// Attaques reçues, pour la fenêtre « Vous avez été touché ! » (cards/attackDialog.js) :
// une carte d'attaque jouée contre moi (Lancer maudit, Poussée de force), le Vol à
// la tire d'un Voleur adverse, ou un piège où mon héros vient de tomber. Module pur,
// vérifié par attackNews.check.js.
//
// La fenêtre raconte, elle ne rejoue rien : le journal a déjà annoncé chaque attaque
// et l'état du serveur en tient déjà compte. Elle s'ouvre au début de MON tour suivant,
// une seule fois par attaque ; un piège, lui, se montre tout de suite (isTrapOnMe), car
// il tombe pendant mon tour. Pour cela, une petite mémoire, gardée par l'onglet :
//   pending  attaques reçues, pas encore montrées (événements tels que reçus)
//   shown    identifiants des attaques déjà montrées ou dépassées

import { ATTACKS_MEMORY_MAX } from "../config/constants.js";
import { findPlayer, isMyTurn } from "../game/gameState.js";
import { captureSentences } from "../game/moveMessages.js";
import { ownedName } from "../game/pawnNames.js";
import { trapStory } from "../traps/trapMessages.js";
import { capitalize, plural } from "../utils/words.js";
import { cardName, findCard } from "./cardList.js";

export const EMPTY_MEMORY = Object.freeze({ pending: [], shown: [] });

/** Vrai si cet événement est une attaque contre moi (jamais pour l'attaquant ni les autres). */
export function isAttackOnMe(event, you) {
  if (event.playerId === you || typeof event.target !== "object" || event.target?.playerId !== you) return false;
  if (event.type === "cardPlayed") return findCard(event.card)?.kind === "attack";
  // Coup de bouclier à l'aveugle, la nuit : seul le repoussé sait qu'il a été touché (règle 35).
  return event.type === "powerUsed" && (event.power === "steal" || event.blind === true);
}

/** Vrai si un piège vient de se déclencher sous un de mes héros (je suis la victime). */
export const isTrapOnMe = (event, you) => event.type === "trapTriggered" && event.playerId === you;

/** Une action du serveur ne donne qu'une carte jouée ou qu'un pouvoir : sa version et son type suffisent. */
export const attackId = (event) => `${event.version}:${event.type}`;

/** Ces événements prouvent que mon tour est passé : une attaque plus ancienne est dépassée. */
const endsMyTurn = (event, you) => event.playerId === you && (event.type === "rolled" || event.type === "timedOut");

const remember = (shown, ids) => [...shown, ...ids].slice(-ATTACKS_MEMORY_MAX);

/**
 * Piège tombé sur moi, à montrer tout de suite : la mémoire où il est marqué « montré »,
 * ou null s'il ne me concerne pas ou a déjà été montré (une seule fois).
 */
export function takeTrap(memory, event, you) {
  const id = attackId(event);
  if (!isTrapOnMe(event, you) || memory.shown.includes(id)) return null;
  return { pending: memory.pending, shown: remember(memory.shown, [id]) };
}

/**
 * Retient les attaques reçues dans des événements, dans l'ordre. Une attaque déjà
 * connue n'est jamais ajoutée deux fois. Si mon tour passe ensuite (même liste), les
 * attaques en attente sont dépassées : elles ne seront pas montrées.
 * @param {{pending: object[], shown: string[]}} memory
 * @param {object[]} events événements lus par api/responses.js
 * @param {number} you mon identifiant
 */
export function noteAttacks(memory, events, you) {
  let { pending, shown } = memory;
  for (const event of events) {
    const id = attackId(event);
    if (isAttackOnMe(event, you) && !shown.includes(id) && !pending.some((known) => attackId(known) === id)) {
      pending = [...pending, event];
    } else if (endsMyTurn(event, you) && pending.length > 0) {
      shown = remember(shown, pending.map(attackId));
      pending = [];
    }
  }
  return pending === memory.pending && shown === memory.shown ? memory : { pending, shown };
}

/**
 * Au début de mon tour : les attaques à montrer, et la mémoire où elles sont déjà
 * marquées « montrées » (un rechargement ne les remontre pas).
 * @returns {{attacks: object[], memory: object}} attacks vide : rien à montrer
 */
export function takeAttacks(memory, game) {
  if (memory.pending.length === 0 || !isMyTurn(game)) return { attacks: [], memory };
  return {
    attacks: memory.pending,
    memory: { pending: [], shown: remember(memory.shown, memory.pending.map(attackId)) },
  };
}

/** Une Poussée de force ou un coup à l'aveugle gardés ont tout ce que leur phrase lit (recul, captures). */
const hasPushFields = (event) => (event.card !== "forcePush" && event.blind !== true) || (Number.isInteger(event.targetFrom)
  && Number.isInteger(event.targetTo) && Array.isArray(event.captured) && Array.isArray(event.resisted));

/**
 * Mémoire lue dans l'onglet ; abîmée ou absente : vide. Seules les attaques contre moi
 * (`you`) sont gardées en attente, avec ce qu'il faut pour les raconter.
 */
export function readMemory(text, you) {
  try {
    const memory = JSON.parse(text);
    const isList = (value) => Array.isArray(value);
    if (!isList(memory?.pending) || !isList(memory?.shown) || !memory.shown.every((id) => typeof id === "string")) {
      return EMPTY_MEMORY;
    }
    const isStory = (event) => typeof event === "object" && event !== null && Number.isInteger(event.version)
      && Number.isInteger(event.playerId) && isAttackOnMe(event, you) && hasPushFields(event);
    return { pending: memory.pending.filter(isStory), shown: memory.shown };
  } catch {
    return EMPTY_MEMORY;
  }
}

// --- Récit, dans la fenêtre ---

const nameOf = (game, playerId) => findPlayer(game, playerId)?.name ?? "Un adversaire";

const STORIES = Object.freeze({
  cursedRoll: (event, game) => `${nameOf(game, event.playerId)} vous a lancé un Lancer maudit\u00a0: `
    + "votre prochain lancer sera divisé par 2 (arrondi en dessous, au moins 1). Un Dé pipé l'annule.",
  forcePush: (event, game) => [
    `${nameOf(game, event.playerId)} a repoussé ${ownedName(game, event.target)} de `
      + `${plural(event.targetFrom - event.targetTo, "case")} avec une Poussée de force.`,
    ...captureSentences(game, event.captured, event.resisted),
  ].join(" "),
});

/**
 * Ce que la fenêtre montre d'une attaque : l'image (la carte jouée, ou le Voleur), son
 * nom et la phrase, ex. « Bob vous a lancé un Lancer maudit : … », « Le Voleur de Bob
 * vous a volé la carte Sprint double (Vol à la tire). »
 * @returns {{id: string, kind: string, icon: string, name: string, text: string}} kind : sorte de
 *   la carte montrée (cards/cardList.js), « attack » ou « trap »
 */
export function describeAttack(event, game) {
  const id = attackId(event);
  if (event.type === "trapTriggered") {
    return { id, kind: "trap", icon: event.card, name: cardName(event.card), text: trapStory(event, game) };
  }
  if (event.type === "cardPlayed") {
    const card = findCard(event.card);
    // Carte d'attaque sans phrase à elle (ajoutée plus tard) : une phrase générale.
    const story = STORIES[event.card] ?? (() => `${nameOf(game, event.playerId)} a joué ${cardName(event.card)} contre vous.`);
    return { id, kind: "attack", icon: card ? card.id : "moon", name: cardName(event.card), text: story(event, game) };
  }
  if (event.blind) {
    const knight = ownedName(game, { playerId: event.playerId, pawn: event.pawn });
    const text = [
      `Dans la nuit, ${knight} a repoussé ${ownedName(game, event.target)} de `
        + `${plural(event.targetFrom - event.targetTo, "case")} avec un Coup de bouclier.`,
      ...captureSentences(game, event.captured, event.resisted),
    ].join(" ");
    return { id, kind: "attack", icon: "knight", name: "Coup de bouclier", text };
  }
  const thief = capitalize(ownedName(game, { playerId: event.playerId, pawn: event.pawn }));
  const known = findCard(event.stolen);
  return {
    id,
    kind: "attack",
    icon: "thief",
    name: "Vol à la tire",
    text: `${thief} vous a volé ${known ? `la carte ${known.name}` : "une carte"} (Vol à la tire).`,
  };
}
