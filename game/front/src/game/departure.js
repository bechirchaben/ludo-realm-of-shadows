// Départ d'un joueur : ce que l'on perd en quittant, et ce que voient les
// autres. Module pur, vérifié par departure.check.js. Il applique les rangs du
// contrat (docs/api.md, « Quitter la partie ») seulement pour prévenir : c'est
// le serveur qui classe.

import { FINISH_PROGRESS } from "../config/constants.js";
import { rankLabel } from "../players/playerStats.js";
import { me, winner } from "./gameState.js";

const UNKNOWN_GAME = "Vous ne pourrez plus revenir dans cette partie.";
const NOTHING_TO_LOSE = "Vous n'avez rien à perdre : votre classement est gardé.";

/** Phrase de la fenêtre « Voulez-vous vraiment quitter la partie ? ». */
export function leaveConsequence(game) {
  if (!game) return UNKNOWN_GAME;
  if (game.status === "waiting") {
    return game.players.length === 1
      ? "Il n'y a que vous dans cette partie : elle sera supprimée."
      : "Votre place sera libérée pour un autre joueur.";
  }
  if (game.status === "finished" || me(game).rank !== null) return NOTHING_TO_LOSE;

  const others = game.players.filter((player) => player.rank === null && player.id !== game.you);
  // Celui qui part prend la dernière place encore libre.
  const taken = game.players.map((player) => player.rank);
  const myRank = rankLabel(game.players.map((_, index) => index + 1).findLast((rank) => !taken.includes(rank)));
  if (others.length > 1) {
    return `La partie continuera sans vous : vous serez ${myRank} et vos personnages quitteront le plateau.`;
  }
  return winner(game)
    ? `La partie se terminera et vous serez ${myRank}.`
    : `${others[0].name} gagnera la partie.`;
}

/**
 * Vrai si les personnages de ce joueur ne sont plus en jeu : il est parti avant
 * la fin et le serveur les a retirés. Un joueur qui a tout rentré garde les siens. Parti
 * après la fin, un joueur resté entièrement à l'écurie n'est plus affiché non plus.
 */
export const isWithdrawn = (player) =>
  player.left && player.pawns.every((pawn) => pawn.progress === null);

/** Vrai si le vainqueur n'a pas tout rentré : il a gagné par le départ des autres. */
export function isWonByDeparture(game) {
  const first = winner(game);
  return first !== null && first.pawns.some((pawn) => pawn.progress !== FINISH_PROGRESS);
}

/** « Bob a quitté la partie. », « Bob et Chloé ont quitté la partie. » */
export function departuresText(names) {
  const verb = names.length > 1 ? "ont" : "a";
  const list = names.length > 1 ? `${names.slice(0, -1).join(", ")} et ${names.at(-1)}` : names[0];
  return `${list} ${verb} quitté la partie.`;
}

/** Fin de partie : phrase de l'annonce, qui nomme le vainqueur s'il n'a pas pu finir. */
export function gameOverText(game) {
  if (!isWonByDeparture(game)) return "La partie est terminée.";
  const first = winner(game);
  return `La partie est terminée : ${first.id === game.you ? "vous avez" : `${first.name} a`} gagné !`;
}
