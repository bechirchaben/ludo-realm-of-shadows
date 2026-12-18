// Cartes que je peux jouer maintenant : un bloc par carte jouable (un élément de
// `turn.cards`), titré une fois, avec un bouton court par face ou par cible. Module
// pur, vérifié par game/turnControls.check.js. Tout vient de `turn.cards` (docs/api.md,
// « Cartes Jour ») : le serveur a déjà choisi les cibles permises et calculé leur
// résultat. Chaque bouton porte le corps exact de l'action `card`.

import { circuitPlace, placeOf } from "../board/pawnPath.js";
import { canRoll, findPlayer } from "../game/gameState.js";
import { findCard } from "./cardList.js";
import { cardBlockTitle, cardChoiceText } from "./cardMessages.js";

// Ce qu'on choisit pour jouer une carte (cardList.js, champ `choice`) : chaque élément
// donne un bouton. `body` : champs de l'action `card` en plus du nom de la carte.
const CHOICES = Object.freeze({
  face: ({ faces }) => faces.map((face) => ({ id: String(face), choice: face, body: { face } })),
  none: () => [{ id: null, choice: null, body: {} }],
  player: ({ targets }) => targets.map(({ playerId }) => ({
    id: String(playerId), choice: { playerId }, body: { target: { playerId } },
  })),
  pawn: ({ targets }) => targets.map((target) => ({
    id: `${target.playerId}:${target.pawn}`,
    choice: target,
    body: { target: { playerId: target.playerId, pawn: target.pawn } },
  })),
  // Piège : une case du circuit, choisie sur le plateau (game/turnControls.js, pose d'un piège).
  square: ({ squares }) => squares.map((square) => ({ id: String(square), choice: square, body: { square } })),
});

/**
 * Case du plateau liée à un choix : où arrive le personnage repoussé, ou la case
 * d'un piège.
 */
const previewPlaces = (game, card, choice) => {
  if (card.choice === "pawn") return [placeOf(findPlayer(game, choice.playerId).camp, choice.pawn, choice.targetTo)];
  return card.choice === "square" ? [circuitPlace(choice)] : [];
};

/**
 * @param {object} game état lu par api/responses.js
 * @returns {Array<{key: string, name: string, title: string, icon: string, compact: boolean,
 *   options: Array<{key: string, text: string, action: object, places: string[]}>}>} vide
 *   si le serveur n'attend pas mon lancer ; compact : petits boutons en rangée (faces)
 */
export function cardOptions(game) {
  if (!canRoll(game)) return [];
  return game.turn.cards.map((playable) => {
    const card = findCard(playable.card);
    return {
      key: card.id,
      name: card.name,
      title: cardBlockTitle(card),
      icon: card.id,
      compact: card.choice === "face",
      options: CHOICES[card.choice](playable).map(({ id, choice, body }) => ({
        // Nom unique du bouton, ex. « cursedRoll:5 », « forcePush:5:2 », « doubleSprint ».
        key: id === null ? card.id : `${card.id}:${id}`,
        text: cardChoiceText(game, card, choice),
        action: { card: card.id, ...body },
        places: previewPlaces(game, card, choice),
      })),
    };
  });
}
