// Structure de l'accueil : deux formulaires, « Créer une partie » et
// « Rejoindre une partie ». Chaque champ a son étiquette, son aide et la place
// de son message d'erreur, reliées entre elles pour les lecteurs d'écran.

import {
  CODE_LENGTH,
  MAX_PLAYERS,
  MIN_PLAYERS,
  NAME_MAX_LENGTH,
  NAME_MIN_LENGTH,
} from "../config/constants.js";
import { headerStructure } from "../ui/appHeader.js";

function fieldStructure({ formId, name, label, help, props }) {
  const id = `${formId}-${name}`;
  return {
    tag: "div",
    props: { class: "field" },
    children: [
      { tag: "label", props: { class: "field__label", for: id }, children: [label] },
      {
        tag: "input",
        props: {
          id, name, type: "text", class: `field__input field__input--${name}`, required: "",
          "aria-describedby": `${id}-help ${id}-error`, ...props,
        },
      },
      { tag: "p", props: { id: `${id}-help`, class: "field__help" }, children: [help] },
      { tag: "p", props: { id: `${id}-error`, class: "field__error", dataError: name } },
    ],
  };
}

const nameField = (formId) => fieldStructure({
  formId,
  name: "name",
  label: "Votre pseudo",
  help: `De ${NAME_MIN_LENGTH} à ${NAME_MAX_LENGTH} caractères.`,
  props: { autocomplete: "nickname" },
});

const codeField = (formId) => fieldStructure({
  formId,
  name: "code",
  label: "Code de la partie",
  help: `${CODE_LENGTH} lettres ou chiffres, donnés par la personne qui a créé la partie.`,
  props: { autocomplete: "off", autocapitalize: "characters", spellcheck: "false" },
});

/** novalidate : les messages du jeu remplacent les bulles du navigateur. */
function formStructure({ id, title, fields, submit }) {
  return {
    tag: "form",
    props: { id, class: "entry-form", novalidate: "", "aria-labelledby": `${id}-title` },
    children: [
      { tag: "h2", props: { id: `${id}-title`, class: "entry-form__title" }, children: [title] },
      ...fields,
      { tag: "p", props: { class: "entry-form__error", role: "alert" } },
      { tag: "button", props: { type: "submit", class: "button button--primary entry-form__submit" }, children: [submit] },
    ],
  };
}

export const FORM_IDS = Object.freeze({ create: "create-game", join: "join-game" });

export function homeStructure() {
  return {
    tag: "div",
    props: { class: "app" },
    children: [
      headerStructure(),
      {
        tag: "main",
        props: { class: "home" },
        children: [
          // Message d'accueil (partie perdue…) : reçoit le focus s'il est rempli.
          { tag: "p", props: { class: "home__notice", tabindex: "-1", hidden: "" } },
          {
            tag: "p",
            props: { class: "home__intro" },
            children: [
              `Un Ludo en ligne de ${MIN_PLAYERS} à ${MAX_PLAYERS} joueurs : créez une partie et envoyez `
                + "son code à vos amis, ou rejoignez la leur.",
            ],
          },
          {
            tag: "div",
            props: { class: "home__forms" },
            children: [
              formStructure({
                id: FORM_IDS.create,
                title: "Créer une partie",
                fields: [nameField(FORM_IDS.create)],
                submit: "Créer la partie",
              }),
              formStructure({
                id: FORM_IDS.join,
                title: "Rejoindre une partie",
                fields: [codeField(FORM_IDS.join), nameField(FORM_IDS.join)],
                submit: "Rejoindre la partie",
              }),
            ],
          },
        ],
      },
    ],
  };
}
