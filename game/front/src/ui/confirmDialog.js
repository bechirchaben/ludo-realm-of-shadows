// Fenêtre de confirmation au milieu de l'écran, réutilisable : une question,
// une phrase, « Oui » et « Non ». Élément <dialog> du navigateur : il enferme la
// navigation au clavier, ferme avec Échap et assombrit le reste de la page.

/**
 * @param {{id: string, question: string, confirmText: string, cancelText: string}} options
 */
export function confirmDialogStructure({ id, question, confirmText, cancelText }) {
  const titleId = `${id}-title`;
  const textId = `${id}-text`;
  return {
    tag: "dialog",
    props: {
      id, class: "confirm-dialog", role: "alertdialog",
      "aria-labelledby": titleId, "aria-describedby": textId,
    },
    children: [
      { tag: "h2", props: { id: titleId, class: "confirm-dialog__title" }, children: [question] },
      // Régions lues par les lecteurs d'écran : pendant que la fenêtre est
      // ouverte, celles du reste de la page ne le sont pas.
      { tag: "p", props: { id: textId, class: "confirm-dialog__text", "aria-live": "polite" } },
      { tag: "p", props: { class: "confirm-dialog__error", role: "alert" } },
      {
        tag: "div",
        props: { class: "confirm-dialog__actions" },
        children: [
          { tag: "button", props: { type: "button", class: "button confirm-dialog__confirm" }, children: [confirmText] },
          { tag: "button", props: { type: "button", class: "button button--primary confirm-dialog__cancel" }, children: [cancelText] },
        ],
      },
    ],
  };
}

/**
 * @param {HTMLDialogElement} dialog
 * @param {{
 *   onConfirm: () => Promise<void>,
 *   errorText: (error: unknown) => string
 * }} options onConfirm : fait l'action ; en cas d'échec, la fenêtre reste
 *   ouverte avec le message d'errorText et on peut réessayer
 */
export function setupConfirmDialog(dialog, { onConfirm, errorText }) {
  const text = dialog.querySelector(".confirm-dialog__text");
  const errorLine = dialog.querySelector(".confirm-dialog__error");
  const confirmButton = dialog.querySelector(".confirm-dialog__confirm");
  const cancelButton = dialog.querySelector(".confirm-dialog__cancel");
  let opener = null;
  let sending = false;
  let disposed = false;

  function showError(message) {
    errorLine.textContent = message ?? "";
  }

  /** aria-disabled plutôt que disabled : le bouton garde le focus clavier. */
  function setSending(value) {
    sending = value;
    [confirmButton, cancelButton].forEach((button) =>
      button.setAttribute("aria-disabled", String(value)));
    dialog.setAttribute("aria-busy", String(value));
  }

  function show() {
    if (!dialog.open) dialog.showModal();
  }

  async function confirm() {
    if (sending) return;
    showError(null);
    setSending(true);
    try {
      await onConfirm();
    } catch (error) {
      if (disposed) return;
      show();
      showError(errorText(error));
    } finally {
      if (!disposed) setSending(false);
    }
  }

  function cancel() {
    if (!sending) dialog.close();
  }

  // Échap vaut « Non », mais la demande déjà partie ne s'annule plus.
  function handleCancel(event) {
    if (sending) event.preventDefault();
  }

  const handleClose = () => opener?.focus();

  const listeners = [
    [confirmButton, "click", confirm],
    [cancelButton, "click", cancel],
    [dialog, "cancel", handleCancel],
    [dialog, "close", handleClose],
  ];
  listeners.forEach(([target, type, listener]) => target.addEventListener(type, listener));

  return {
    /** @param {HTMLElement} button bouton qui ouvre : il retrouve le focus à la fermeture */
    open(button) {
      opener = button;
      showError(null);
      show();
      // Le choix sans conséquence d'abord.
      cancelButton.focus();
    },
    /** Phrase sous la question ; elle peut changer pendant que la fenêtre est ouverte. */
    setText(content) {
      if (text.textContent !== content) text.textContent = content;
    },
    clearError: () => showError(null),
    dispose() {
      disposed = true;
      listeners.forEach(([target, type, listener]) => target.removeEventListener(type, listener));
    },
  };
}
