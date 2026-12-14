// Phrases du bandeau du résultat. Module pur, vérifié par resultMessages.check.js.

import { departuresText, isWonByDeparture } from "../game/departure.js";
import { winner } from "../game/gameState.js";
import { rankLabel } from "./playerStats.js";

/** « Vous avez gagné ! », ou null tant que personne n'a gagné. */
export function resultTitle(game) {
  const first = winner(game);
  if (!first) return null;
  return first.id === game.you ? "Vous avez gagné !" : `${first.name} a gagné !`;
}

/** Sous le titre : si la partie continue, et qui est parti si cela a décidé de la victoire. */
export function resultText(game) {
  if (game.status !== "finished") return "La partie continue pour les places suivantes.";
  const ending = "La partie est terminée. Classement :";
  if (!isWonByDeparture(game)) return ending;
  const gone = game.players.filter((player) => player.left && player.rank > 1);
  return gone.length > 0 ? `${departuresText(gone.map((player) => player.name))} ${ending}` : ending;
}

/** Ligne du classement, ex. « 3e : Bob (a quitté la partie) ». */
export function rankingText(player, isYou) {
  const note = isYou ? " (vous)" : player.left ? " (a quitté la partie)" : "";
  return `${rankLabel(player.rank)} : ${player.name}${note}`;
}

/** Bouton : le premier relance, les suivants rejoignent la même nouvelle partie. */
export const rematchLabel = (game) =>
  game.rematch ? "Rejoindre la nouvelle partie" : "Relancer la partie";
