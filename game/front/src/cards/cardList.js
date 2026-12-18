// La liste des cartes Jour (docs/regles.md, « Cartes Jour » ; docs/api.md, règles 16
// à 22). C'est le seul endroit où une carte est décrite : ajouter une carte, c'est
// ajouter une ligne ici. Les autres modules de ce dossier lisent cette liste.
//
//   id      nom de la carte dans l'API
//   name    nom affiché
//   kind    sorte de carte (CARD_KINDS) : "attack" vise un adversaire, "self" sert à soi
//   short   effet en une phrase, écrit sur la carte dans la main
//   text    description complète, dans l'aide « Les cartes Jour »
//   choice  ce qu'il faut choisir pour la jouer, donc ce qu'il faut afficher :
//             "face"   un résultat de dé (1 à 6)  → un petit bouton par face
//             "none"   rien                       → un seul bouton
//             "player" un adversaire              → un bouton par joueur (son pseudo)
//             "pawn"   un personnage adverse      → un bouton par personnage, avec aperçu
//   prompt  ce qu'on choisit, écrit après le nom dans le titre du bloc de la carte
//           (« Lancer maudit : choisissez l'adversaire ») ; null : le nom seul
//   button  texte du bouton unique d'une carte sans choix ("none"). Les autres boutons
//           disent la face, le joueur ou le résultat calculé par le serveur (cardMessages.js)
//   copies  nombre d'exemplaires dans le Paquet Jour (règle 16)
//
// Le pictogramme de chaque carte porte son id (board/icons.js).

/** Sortes de cartes : le mot écrit sur la carte, avec son pictogramme (jamais la couleur seule). */
export const CARD_KINDS = Object.freeze({ attack: "Attaque", self: "Pour vous" });

export const CARDS = Object.freeze([
  Object.freeze({
    id: "loadedDice",
    name: "Dé pipé",
    kind: "self",
    short: "Choisissez le résultat de votre prochain lancer.",
    text: "vous choisissez le résultat de votre prochain lancer (1 à 6). Un 6 choisi ne donne pas de relance. "
      + "Il annule un Lancer maudit.",
    choice: "face",
    prompt: "choisissez votre prochain lancer",
    button: null,
    copies: 3,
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
    copies: 2,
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
    copies: 3,
  }),
  Object.freeze({
    id: "forcePush",
    name: "Poussée de force",
    kind: "attack",
    short: "Un héros adverse recule de 2 cases.",
    text: "un héros adverse, n'importe où sur le circuit, recule de 2 cases et capture qui il rejoint "
      + "(sauf étoile, départ ou Chevalier).",
    choice: "pawn",
    prompt: "choisissez le héros à repousser",
    button: null,
    copies: 3,
  }),
]);

const cardsById = new Map(CARDS.map((card) => [card.id, card]));

/** Carte de la liste, ou undefined si l'écran ne la connaît pas (ajoutée plus tard). */
export const findCard = (id) => cardsById.get(id);

/** Nom d'une carte, ex. « Dé pipé ». */
export const cardName = (id) => findCard(id)?.name ?? "carte inconnue";
