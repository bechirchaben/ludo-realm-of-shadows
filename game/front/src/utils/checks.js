// Petites vérifications de type, partagées par les modules qui lisent les
// réponses du serveur. Module pur.

export const isObject = (value) => typeof value === "object" && value !== null && !Array.isArray(value);
export const isBoolean = (value) => typeof value === "boolean";
export const isInteger = (value, min, max = Number.MAX_SAFE_INTEGER) =>
  Number.isInteger(value) && value >= min && value <= max;

/** Identifiant donné par le serveur : entier strictement positif. */
export const isId = (value) => isInteger(value, 1);
