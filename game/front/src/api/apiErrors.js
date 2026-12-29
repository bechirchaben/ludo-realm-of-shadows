// Erreurs de l'API et leur message pour le joueur. Module pur.

import { MIN_PLAYERS } from "../config/constants.js";
import { isObject } from "../utils/checks.js";

// Refus qui prouvent que la session de cet onglet ne vaut plus rien. Tout autre
// 401 ou 404 (serveur web mal réglé, redémarrage…) est traité comme une panne.
const SESSION_LOST_CODES = Object.freeze(["UNAUTHENTICATED", "GAME_NOT_FOUND"]);

/** Le serveur a répondu par un refus (format d'erreur unique, docs/api.md). */
export class ApiError extends Error {
  /**
   * @param {string|null} serverMessage `error.message` du serveur (texte pour le joueur,
   *   ex. la raison d'un ILLEGAL_CARD), ou null s'il n'en a pas envoyé
   */
  constructor(status, code, details = {}, serverMessage = null) {
    super(`Refus du serveur : ${status} ${code}`);
    this.name = "ApiError";
    this.status = status;
    this.code = code;
    this.details = details;
    this.serverMessage = serverMessage;
  }

  /** Jeton refusé ou partie inconnue. */
  get isSessionLost() {
    return SESSION_LOST_CODES.includes(this.code);
  }
}

/**
 * Aucune réponse exploitable : réseau coupé, délai dépassé, réponse illisible. Plus
 * large que NetworkError du framework (réseau coupé seulement), qui en est une des causes.
 */
export class ServerUnreachableError extends Error {
  constructor(message, cause) {
    super(message, { cause });
    this.name = "ServerUnreachableError";
  }
}

/** Construit l'erreur à partir du corps reçu (qui peut ne pas être du JSON). */
export function toApiError(status, body) {
  const error = isObject(body) && isObject(body.error) ? body.error : {};
  const code = typeof error.code === "string" ? error.code : `HTTP_${status}`;
  const message = typeof error.message === "string" && error.message.trim() !== "" ? error.message : null;
  return new ApiError(status, code, isObject(error.details) ? error.details : {}, message);
}

const NETWORK_MESSAGE = "Le serveur ne répond pas. Vérifiez votre connexion, puis réessayez.";
const DEFAULT_MESSAGE = "Le serveur a rencontré un problème. Réessayez dans un instant.";

// Refus sans message : la partie a seulement avancé entre-temps. L'écran se
// remet à jour seul, sans alarmer.
const SILENT_CODES = Object.freeze(["STALE_VERSION", "GAME_ALREADY_STARTED"]);

const MESSAGES = Object.freeze({
  NOT_YOUR_TURN: "Ce n'est plus votre tour.",
  WRONG_STEP: "Ce n'est pas le moment pour cette action.",
  ILLEGAL_MOVE: "Ce personnage ne peut pas jouer cette face.",
  ILLEGAL_POWER: "Ce pouvoir ne peut pas être utilisé maintenant.",
  ILLEGAL_CARD: "Cette carte ne peut pas être jouée maintenant.",
  GAME_NOT_PLAYING: "La partie n'est pas en cours.",
  NOT_HOST: "Seule la personne arrivée la première peut lancer la partie.",
  NOT_ENOUGH_PLAYERS: `Il faut au moins ${MIN_PLAYERS} joueurs pour lancer la partie.`,
  // Relancer une partie finie.
  GAME_NOT_FINISHED: "La partie n'est pas encore finie.",
  GAME_FULL: "La nouvelle partie est complète ou déjà commencée.",
  NAME_TAKEN: "Votre pseudo est déjà pris dans la nouvelle partie. Demandez son code à un autre joueur, "
    + "puis rejoignez-la depuis l'accueil avec un autre pseudo.",
});

/** Message d'une action refusée ou en échec ; null s'il n'y a rien à dire. */
export function actionErrorMessage(error) {
  if (error instanceof ServerUnreachableError) return NETWORK_MESSAGE;
  if (!(error instanceof ApiError)) return DEFAULT_MESSAGE;
  if (SILENT_CODES.includes(error.code)) return null;
  return Object.hasOwn(MESSAGES, error.code) ? MESSAGES[error.code] : DEFAULT_MESSAGE;
}

// La longueur est déjà contrôlée avant l'envoi (lobby/entryRules.js) : un pseudo
// refusé par le serveur contient un caractère qu'il n'accepte pas.
export const NAME_CHARACTERS_MESSAGE =
  "Ce pseudo contient un caractère non accepté (invisible ou mal formé). Retapez-le au clavier.";

const FIELD_MESSAGES = Object.freeze({
  name: NAME_CHARACTERS_MESSAGE,
  code: "Ce code n'est pas valable.",
});

/**
 * Erreur de création ou d'arrivée dans une partie : message par champ
 * (`fields`) et, si aucun champ n'est en cause, message général (`form`).
 * @returns {{fields: {name?: string, code?: string}, form: string|null}}
 */
export function entryErrorMessages(error) {
  if (error instanceof ServerUnreachableError) return { fields: {}, form: NETWORK_MESSAGE };
  if (error instanceof ApiError) {
    switch (error.code) {
      case "NAME_TAKEN":
        return { fields: { name: "Ce pseudo est déjà pris dans cette partie." }, form: null };
      case "GAME_NOT_FOUND":
        return { fields: { code: "Aucune partie n'a ce code. Vérifiez-le." }, form: null };
      case "GAME_FULL":
        return { fields: { code: "Cette partie est complète ou déjà commencée." }, form: null };
      case "INVALID_REQUEST": {
        const refused = Array.isArray(error.details.fields) ? error.details.fields : [];
        const fields = Object.fromEntries(
          Object.entries(FIELD_MESSAGES).filter(([field]) => refused.includes(field))
        );
        if (Object.keys(fields).length > 0) return { fields, form: null };
      }
    }
  }
  return { fields: {}, form: DEFAULT_MESSAGE };
}
