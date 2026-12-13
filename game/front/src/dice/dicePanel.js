// Panneau « Dé » : le dé, le bouton « Lancer le dé », le choix du personnage à
// jouer et le dernier lancer. Les commandes ne sont actives que si le serveur
// les attend de ce joueur ; chaque clic demande, le serveur décide.

import generateStructure from "../../../../framework-js/src/core/generateStructure.js";
import { mountIcons } from "../board/icons.js";
import { diceStructure, rollTo, showFace, NO_FACE } from "./diceView.js";
import { lastRollText } from "./rollResponse.js";

/** @param {{id: string, titleId: string}} options identifiants à relier */
export function dicePanelStructure({ id, titleId }) {
  return {
    tag: "section",
    props: { id, class: "dice-panel", "aria-labelledby": titleId, hidden: "" },
    children: [
      { tag: "h2", props: { id: titleId, class: "dice-panel__title" }, children: ["Dé"] },
      diceStructure(),
      {
        tag: "button",
        props: { type: "button", class: "button button--primary dice-panel__button", "aria-disabled": "true" },
        children: ["Lancer le dé"],
      },
      // Dernier lancer, visible par tous. Pas de région aria-live : l'annonceur
      // de l'écran lit déjà les lancers (pas de double lecture).
      { tag: "p", props: { class: "dice-panel__result" }, children: [lastRollText(null, null)] },
      {
        tag: "div",
        props: { class: "dice-panel__choices", role: "group", "aria-label": "Personnages à jouer" },
      },
      { tag: "p", props: { class: "dice-panel__message" } },
    ],
  };
}

/** Bouton d'un personnage jouable. */
function choiceStructure({ pawn, campId, characterId, text }) {
  return {
    tag: "button",
    props: { type: "button", class: "choice", dataPawn: String(pawn), dataCamp: campId },
    children: [
      { tag: "span", props: { class: "choice__icon", dataIcon: characterId, "aria-hidden": "true" } },
      { tag: "span", props: { class: "choice__text" }, children: [text] },
    ],
  };
}

/**
 * @param {HTMLElement} panel
 * @param {{
 *   onRoll: () => void,
 *   onPlay: (pawn: number) => void,
 *   onPreview: (pawn: number|null) => void
 * }} handlers onPreview : personnage survolé ou qui a le focus
 */
export function setupDicePanel(panel, { onRoll, onPlay, onPreview }) {
  const dice = panel.querySelector(".dice");
  const button = panel.querySelector(".dice-panel__button");
  const result = panel.querySelector(".dice-panel__result");
  const choices = panel.querySelector(".dice-panel__choices");
  const message = panel.querySelector(".dice-panel__message");
  let rollable = false;

  const pawnOfEvent = (event) => {
    const choice = event.target.closest(".choice");
    return choice ? Number(choice.dataset.pawn) : null;
  };

  function handleRoll() {
    if (rollable) onRoll();
  }
  function handleChoice(event) {
    const pawn = pawnOfEvent(event);
    if (pawn !== null) onPlay(pawn);
  }
  const handlePreview = (event) => onPreview(pawnOfEvent(event));
  const clearPreview = () => onPreview(null);

  const listeners = [
    [button, "click", handleRoll],
    [choices, "click", handleChoice],
    [choices, "pointerover", handlePreview],
    [choices, "focusin", handlePreview],
    [choices, "pointerleave", clearPreview],
    [choices, "focusout", clearPreview],
  ];
  listeners.forEach(([target, type, listener]) => target.addEventListener(type, listener));

  /** aria-disabled plutôt que disabled : le bouton garde le focus clavier. */
  function setRollable(value) {
    rollable = value;
    button.setAttribute("aria-disabled", String(!value));
  }

  /** Affiche les personnages jouables ; le focus suit le déroulement du tour. */
  function setChoices(items) {
    const hadChoiceFocus = choices.contains(document.activeElement);
    const focusedPawn = Number(document.activeElement?.dataset.pawn);
    const hadButtonFocus = document.activeElement === button;
    choices.replaceChildren(...items.map((item) => generateStructure(choiceStructure(item))));
    mountIcons(choices);
    // On ne déplace le focus que s'il était déjà dans ce panneau : du bouton
    // du dé vers le premier choix, puis d'un choix disparu vers le bouton.
    if (items.length > 0 && (hadButtonFocus || hadChoiceFocus)) {
      focusChoice(items.some((item) => item.pawn === focusedPawn) ? focusedPawn : items[0].pawn);
    } else if (hadChoiceFocus) button.focus();
  }

  function focusChoice(pawn) {
    choices.querySelector(`[data-pawn="${pawn}"]`)?.focus();
  }

  return {
    setRollable,
    setChoices,
    focusChoice,
    focusButton: () => button.focus(),
    /** Choix visibles mais sans effet pendant l'envoi. */
    setBusy(busy) {
      choices.querySelectorAll(".choice").forEach((choice) =>
        choice.setAttribute("aria-disabled", String(busy)));
      if (busy) setRollable(false);
    },
    showLastRoll(lastRoll, player) {
      showFace(dice, lastRoll?.face ?? NO_FACE);
      result.textContent = lastRollText(lastRoll, player);
    },
    roll: (face, signal) => rollTo(dice, face, signal),
    showMessage(text) {
      message.textContent = text ?? "";
    },
    hideButton(hidden) {
      button.hidden = hidden;
    },
    dispose() {
      listeners.forEach(([target, type, listener]) => target.removeEventListener(type, listener));
    },
  };
}
