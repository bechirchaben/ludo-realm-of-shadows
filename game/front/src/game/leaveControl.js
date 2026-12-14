// « Quitter la partie » : le bouton en bas à droite et sa fenêtre de
// confirmation. La partie continue derrière la fenêtre, dont la phrase suit
// l'état du serveur.

import { actionErrorMessage } from "../api/apiErrors.js";
import { confirmDialogStructure, setupConfirmDialog } from "../ui/confirmDialog.js";
import { leaveConsequence } from "./departure.js";

/** @param {{id: string}} options */
export function leaveButtonStructure({ id }) {
  return {
    tag: "button",
    props: { id, type: "button", class: "button app__leave", "aria-haspopup": "dialog" },
    children: ["Quitter la partie"],
  };
}

/** @param {{id: string}} options */
export function leaveDialogStructure({ id }) {
  return confirmDialogStructure({
    id,
    question: "Voulez-vous vraiment quitter la partie ?",
    confirmText: "Oui",
    cancelText: "Non",
  });
}

/**
 * @param {{button: HTMLElement, dialog: HTMLDialogElement}} elements
 * @param {{onLeave: () => Promise<void>}} options onLeave : demande au serveur ;
 *   lève une erreur en cas d'échec
 */
export function setupLeaveControl({ button, dialog }, { onLeave }) {
  const confirmation = setupConfirmDialog(dialog, {
    onConfirm: onLeave, errorText: actionErrorMessage,
  });
  const open = () => confirmation.open(button);
  const show = (game) => confirmation.setText(leaveConsequence(game));

  show(null);
  button.addEventListener("click", open);

  return {
    show,
    /** Le serveur répond de nouveau : le message de panne ne vaut plus. */
    connectionRestored: confirmation.clearError,
    dispose() {
      button.removeEventListener("click", open);
      confirmation.dispose();
    },
  };
}
