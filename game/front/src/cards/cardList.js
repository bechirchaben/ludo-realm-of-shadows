// La liste des cartes Jour (docs/regles.md, « Cartes Jour » et « Pièges » ; docs/api.md,
// règles 16 à 25). C'est le seul endroit où une carte est décrite : ajouter une carte, c'est
// ajouter une ligne ici. Les autres modules de ce dossier lisent cette liste.
//
//   id      nom de la carte dans l'API
//   name    nom affiché
//   kind    sorte de carte (CARD_KINDS) : "attack" vise un adversaire, "self" sert à soi,
//           "trap" se cache sur le plateau
//   short   effet en une phrase, écrit sur la carte dans la main
//   text    description complète, dans l'aide « Les cartes Jour »
//   choice  ce qu'il faut choisir pour la jouer, donc ce qu'il faut afficher :
//             "face"   un résultat de dé (1 à 6)  → un petit bouton par face
//             "none"   rien                       → un seul bouton
//             "player" un adversaire              → un bouton par joueur (son pseudo)
//             "pawn"   un personnage adverse      → un bouton par personnage, avec aperçu
//             "square" une case du circuit         → on la choisit sur le plateau (traps/)
//   prompt  ce qu'on choisit, écrit après le nom dans le titre du bloc de la carte
//           (« Lancer maudit : choisissez l'adversaire ») ; null : le nom seul
//   button  texte du bouton unique d'une carte sans choix ("none"). Les autres boutons
//           disent la face, le joueur ou le résultat calculé par le serveur (cardMessages.js)
//
// Le pictogramme de chaque carte porte son id (board/icons.js).

import { FORCE_PUSH_DISTANCE, SPIKE_TRAP_DISTANCE } from "../config/constants.js";
import { plural } from "../utils/words.js";

/** Sortes de cartes : le mot écrit sur la carte, avec son pictogramme (jamais la couleur seule). */
export const CARD_KINDS = Object.freeze({ attack: "Attaque", self: "Pour vous", trap: "Piège" });

export const CARDS = Object.freeze([
  Object.freeze({
    id: "loadedDice",
    name: "Dé pipé",
    kind: "self",
    short: "Choisissez le résultat de votre prochain lancer.",
    text: "vous choisissez le résultat de votre prochain lancer (1 à 6). Un 6 choisi ne donne pas de relance. "
      + "Il annule un Lancer maudit. Le Cheval ne trotte pas : il avance exactement du chiffre choisi.",
    choice: "face",
    prompt: "choisissez votre prochain lancer",
    button: null,
  }),
  Object.freeze({
    id: "doubleSprint",
    name: "Sprint double",
    kind: "self",
    short: "Rejouez un tour complet après celui-ci.",
    text: "à la fin de ce tour, vous rejouez un tour complet. Pas pendant ce tour en plus.",
    choice: "none",
    prompt: null,
    button: "Rejouer un tour complet après celui-ci",
  }),
  Object.freeze({
    id: "cursedRoll",
    name: "Lancer maudit",
    kind: "attack",
    short: "Le prochain lancer d'un adversaire est divisé par 2.",
    text: "le prochain lancer d'un adversaire est divisé par 2 (arrondi en dessous, au moins 1).",
    choice: "player",
    prompt: "choisissez l'adversaire",
    button: null,
  }),
  Object.freeze({
    id: "forcePush",
    name: "Poussée de force",
    kind: "attack",
    short: `Un héros adverse recule de ${plural(FORCE_PUSH_DISTANCE, "case")}.`,
    text: `un héros adverse, n'importe où sur le circuit, recule de ${plural(FORCE_PUSH_DISTANCE, "case")} et capture qui il rejoint `
      + "(sauf étoile, départ ou Chevalier). Impossible la nuit.",
    choice: "pawn",
    prompt: "choisissez le héros à repousser",
    button: null,
  }),
  Object.freeze({
    id: "pitTrap",
    name: "Fosse piégée",
    kind: "trap",
    short: "Cachée sur une case : l'adversaire qui s'y arrête perd son tour.",
    text: "cachée sur une case vide du circuit (ni étoile ni départ), vue de vous seul. L'adversaire qui "
      + "s'y arrête avec le dé arrête son tour, sans relance, et passe le suivant.",
    choice: "square",
    prompt: "choisissez la case du piège",
    button: null,
  }),
  Object.freeze({
    id: "spikeTrap",
    name: "Case à pics",
    kind: "trap",
    short: `Cachée sur une case : l'adversaire qui s'y arrête recule de ${plural(SPIKE_TRAP_DISTANCE, "case")}.`,
    text: "cachée sur une case vide du circuit (ni étoile ni départ), vue de vous seul. Le héros adverse "
      + `qui s'y arrête avec le dé recule de ${plural(SPIKE_TRAP_DISTANCE, "case")}, sans capturer personne.`,
    choice: "square",
    prompt: "choisissez la case du piège",
    button: null,
  }),
]);

const cardsById = new Map(CARDS.map((card) => [card.id, card]));

/** Carte de la liste, ou undefined si l'écran ne la connaît pas (ajoutée plus tard). */
export const findCard = (id) => cardsById.get(id);

/** Nom d'une carte, ex. « Dé pipé ». */
export const cardName = (id) => findCard(id)?.name ?? "carte inconnue";
