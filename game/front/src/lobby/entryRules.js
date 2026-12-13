// Saisie du pseudo et du code de partie : mise en forme et premier contrôle,
// pour répondre tout de suite au joueur. Le serveur refait tous les contrôles.
// Module pur, vérifié par entryRules.check.js.

import { NAME_CHARACTERS_MESSAGE } from "../api/apiErrors.js";
import {
  CODE_CHARACTERS,
  CODE_LENGTH,
  CODE_PARAMETER,
  NAME_MAX_LENGTH,
  NAME_MIN_LENGTH,
} from "../config/constants.js";

const CONTROL_CHARACTER = /\p{Cc}/u;

/**
 * Espaces autour retirés, puis forme normalisée (NFC) : une lettre accentuée
 * devient un seul caractère, quel que soit le clavier. Le serveur l'attend.
 */
export const cleanName = (value) => value.trim().normalize("NFC");

/** Le code accepte les minuscules et les espaces d'un copier-coller. */
export const cleanCode = (value) => value.replace(/\s/g, "").toUpperCase();

/** @returns {string|null} message d'erreur, ou null si le pseudo convient */
export function nameError(name) {
  // [...name] compte les caractères, pas les unités internes de JavaScript.
  const { length } = [...name];
  if (length === 0) return "Écrivez un pseudo.";
  if (length < NAME_MIN_LENGTH || length > NAME_MAX_LENGTH) {
    return `Le pseudo doit avoir de ${NAME_MIN_LENGTH} à ${NAME_MAX_LENGTH} caractères.`;
  }
  return CONTROL_CHARACTER.test(name) ? NAME_CHARACTERS_MESSAGE : null;
}

/** @returns {string|null} message d'erreur, ou null si le code a la bonne forme */
export function codeError(code) {
  if (code.length === 0) return "Écrivez le code de la partie.";
  if (code.length !== CODE_LENGTH) return `Le code a ${CODE_LENGTH} caractères.`;
  return [...code].every((character) => CODE_CHARACTERS.includes(character))
    ? null
    : "Le code n'utilise ni I, ni O, ni 0, ni 1, ni signe.";
}

/** Lien d'invitation à partir de l'adresse de la page. */
export function inviteLink(pageUrl, code) {
  const url = new URL(pageUrl);
  url.search = "";
  url.hash = "";
  url.searchParams.set(CODE_PARAMETER, code);
  return url.href;
}

/** Code présent dans l'adresse, ou chaîne vide. */
export const codeFromUrl = (pageUrl) =>
  cleanCode(new URL(pageUrl).searchParams.get(CODE_PARAMETER) ?? "").slice(0, CODE_LENGTH);
