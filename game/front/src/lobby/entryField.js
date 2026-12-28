// Champs de l'accueil : ce que chacun demande, et son affichage. L'étiquette,
// l'aide et le message d'erreur sont reliés au champ pour les lecteurs d'écran.

import { CODE_LENGTH, NAME_MAX_LENGTH, NAME_MIN_LENGTH } from "../config/constants.js";
import { cleanCode, cleanName, codeError, nameError } from "./entryRules.js";

/** clean : met la saisie en forme ; findError : message d'erreur, ou null. */
export const ENTRY_FIELDS = Object.freeze({
  name: Object.freeze({
    label: "Votre pseudo",
    help: `De ${NAME_MIN_LENGTH} à ${NAME_MAX_LENGTH} caractères.`,
    attributes: { autocomplete: "nickname" },
    clean: cleanName,
    findError: nameError,
  }),
  code: Object.freeze({
    label: "Code de la partie",
    help: `${CODE_LENGTH} lettres ou chiffres, donnés par la personne qui a créé la partie.`,
    attributes: { autocomplete: "off", autocapitalize: "characters", spellcheck: "false" },
    clean: cleanCode,
    findError: codeError,
  }),
});

/**
 * Composant : un champ de ENTRY_FIELDS. La saisie remonte au formulaire par
 * l'événement « input », écouté par entryForm.js.
 * @param {{formId: string, name: string, value: string, error?: string|null}} props
 */
export function EntryField({ formId, name, value, error }) {
  const { label, help, attributes } = ENTRY_FIELDS[name];
  const id = `${formId}-${name}`;
  return {
    tag: "div",
    props: { class: "form-field" },
    children: [
      { tag: "label", props: { class: "form-field__label", for: id }, children: [label] },
      {
        tag: "input",
        props: {
          id, name, type: "text", class: `form-field__input entry-form__${name}`, required: true, value,
          "aria-describedby": `${id}-help ${id}-error`, "aria-invalid": error ? "true" : null, ...attributes,
        },
      },
      { tag: "p", props: { id: `${id}-help`, class: "form-field__help" }, children: [help] },
      { tag: "p", props: { id: `${id}-error`, class: "form-field__error", dataError: name }, children: [error] },
    ],
  };
}
