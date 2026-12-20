// État partagé d'une partie (« store ») : tout ce que l'écran doit montrer. Il y
// en a un par partie, créé par ui/gameScreen.js. La synchronisation, la file
// d'événements et les commandes le remplissent ; les composants le lisent.

import { createStore } from "../../../../framework-js/src/framework.js";
import { NO_FACE } from "../config/constants.js";
import { leaveConsequence } from "./departure.js";

const LOADING_TEXT = "Chargement de la partie…";

/**
 * Deux sortes de champs. Un ÉTAT dit ce qui est affiché. Une DEMANDE est faite
 * une fois : c'est un nouvel objet à chaque fois, même si son contenu est le
 * même, et celui à qui elle s'adresse la reconnaît à cela.
 */
export const createGameStore = () => createStore({
  // --- États ---
  game: null, // partie affichée (docs/api.md) ; null : pas encore reçue
  receivedAt: 0, // moment de sa réception (performance.now()), pour le minuteur
  dice: { face: NO_FACE, isRolling: false }, // face : la dernière connue
  controls: { // commandes du joueur, écrites par game/turnControls.js
    canRoll: false,
    rollReason: null, // pourquoi le dé attend alors que c'est mon tour (choix du Vol), ou null
    steal: null, // Vol à la main pleine : { card } (la carte volée qui attend mon choix), ou null
    isBusy: false, // envoi ou animation en cours : les choix ne répondent plus
    choices: [], // personnages à jouer : [{ pawn, campId, characterId, text }]
    // Avant le lancer, un bloc par héros qui peut utiliser son pouvoir, et par carte
    // jouable : [{ key, name, title, icon, compact, campId, options: [{ key, text }] }].
    // Ses choix s'ouvrent sous la tuile du héros ou sous la carte (ui/choiceList.js).
    powers: [],
    cards: [],
    trap: null, // pose d'un piège : { card, name, places } (cases permises du plateau), ou null
    message: null, // refus ou panne (ui/panelMessage.js)
    version: null, // version de la partie à laquelle correspondent ces commandes
  },
  targets: [], // cases d'arrivée montrées en aperçu, ex. ["circuit-12"]
  selection: null, // phrase « Case sélectionnée », sous le plateau
  journal: [], // [{ id, text }], la ligne la plus récente d'abord
  highlight: null, // dernier fait marquant, répété près du tour
  rematchNews: null, // qui a relancé une partie ; null : inconnu
  status: LOADING_TEXT, // bandeau du haut : chargement ou connexion perdue
  reconnections: 0, // nombre de fois où la connexion est revenue
  leaveText: leaveConsequence(null), // ce que l'on perd en quittant

  // --- Demandes ---
  focus: null, // { on: "waiting" | "turn" | "dice" | "choice" | "board" | "result" | "leave", pawn? }
  leaveRequest: null, // {} : ouvrir la fenêtre « Quitter »
  announcement: null, // { text } à lire par les lecteurs d'écran
  drawn: null, // { count, version } : je viens de piocher (animation de la main)
  attackNews: null, // { attacks } : attaques reçues, à montrer (cards/attackNews.js)
  slides: [], // personnages à faire glisser : [{ campId, pawn, progress, ms }]
  trapHit: null, // héros pris dans un piège : { campId, pawn, place, motion, ms } (traps/trapHit.js)
  phaseNews: null, // { phase } : la nuit tombe ou le jour se lève (bandeau, night/phaseBanner.js)
});
