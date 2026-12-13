// Comportement d'un formulaire d'entrée : contrôle la saisie, montre les
// erreurs sous les champs, bloque le double envoi et rétablit tout en cas
// d'échec.

import { ApiError, entryErrorMessages } from "../api/apiErrors.js";
import { cleanCode, cleanName, codeError, nameError } from "./entryRules.js";

const CLEANERS = Object.freeze({ name: cleanName, code: cleanCode });
const CHECKS = Object.freeze({ name: nameError, code: codeError });

/**
 * @param {HTMLFormElement} form
 * @param {{
 *   submit: (values: {name: string, code?: string}) => Promise<object>,
 *   onSuccess: (entry: object) => void
 * }} options submit : envoi au serveur, en ApiError ou NetworkError en cas
 *   d'échec ; onSuccess : reçoit la réponse
 * @returns {() => void} fonction qui retire les écouteurs
 */
export function setupEntryForm(form, { submit, onSuccess }) {
  const inputs = [...form.querySelectorAll("input")];
  const button = form.querySelector('[type="submit"]');
  const formError = form.querySelector(".entry-form__error");
  let sending = false;
  let disposed = false;

  function showFieldError(input, message) {
    form.querySelector(`[data-error="${input.name}"]`).textContent = message ?? "";
    if (message) input.setAttribute("aria-invalid", "true");
    else input.removeAttribute("aria-invalid");
  }

  /** Montre les erreurs et place le focus sur le premier champ en cause. */
  function showErrors({ fields, form: general }) {
    inputs.forEach((input) => showFieldError(input, fields[input.name] ?? null));
    formError.textContent = general ?? "";
    inputs.find((input) => fields[input.name])?.focus();
  }

  function setSending(value) {
    sending = value;
    button.setAttribute("aria-disabled", String(value));
    form.setAttribute("aria-busy", String(value));
  }

  async function handleSubmit(event) {
    event.preventDefault();
    if (sending) return;
    const values = {};
    const fields = {};
    for (const input of inputs) {
      values[input.name] = CLEANERS[input.name](input.value);
      const message = CHECKS[input.name](values[input.name]);
      if (message) fields[input.name] = message;
    }
    showErrors({ fields, form: null });
    if (Object.keys(fields).length > 0) return;

    setSending(true);
    let entry;
    try {
      entry = await submit(values);
    } catch (error) {
      if (disposed) return;
      // Un refus du serveur (pseudo pris…) est normal : seul le reste est noté.
      if (!(error instanceof ApiError)) console.error(error);
      showErrors(entryErrorMessages(error));
      return;
    } finally {
      if (!disposed) setSending(false);
    }
    // Hors du try : une erreur de l'écran suivant n'est pas un échec d'envoi.
    if (!disposed) onSuccess(entry);
  }

  // Corriger un champ efface son message.
  const handleInput = (event) => showFieldError(event.target, null);

  form.addEventListener("submit", handleSubmit);
  form.addEventListener("input", handleInput);
  return () => {
    disposed = true;
    form.removeEventListener("submit", handleSubmit);
    form.removeEventListener("input", handleInput);
  };
}
