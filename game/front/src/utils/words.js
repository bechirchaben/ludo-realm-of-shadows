// Petites tournures françaises, partagées par les phrases de la partie. Module
// pur, vérifié par words.check.js.

/** « de Bob », « d'Alice ». */
export const ofName = (name) => (/^[aeiouàâäéèêëîïôöùûü]/i.test(name) ? `d'${name}` : `de ${name}`);

/** « 1 case », « 2 cases ». */
export const plural = (count, word) => `${count} ${word}${count > 1 ? "s" : ""}`;

/** « a », « a et b », « a, b et c ». */
export const listOf = (items) =>
  (items.length > 1 ? `${items.slice(0, -1).join(", ")} et ${items.at(-1)}` : items.join(""));

/** Majuscule au début d'une phrase. */
export const capitalize = (text) => text.charAt(0).toUpperCase() + text.slice(1);
