// Les personnages sur le plateau : crée leurs éléments, les range dans leur
// emplacement, les déplace et tient à jour le nom de chaque case.
//
// Un personnage est toujours DANS l'élément de sa case. Pour animer un pas, on
// le change de case, puis on le fait glisser depuis son ancienne position :
// même si l'animation est coupée, il est déjà au bon endroit.

import generateStructure from "../../../../framework-js/src/core/generateStructure.js";
import { pawnName, stopLabel } from "./boardModel.js";
import { placeOf } from "./pawnPath.js";
import { pawnStructure } from "./pawnView.js";
import { mountIcons } from "./icons.js";

const MOVABLE_CLASS = "pawn--movable";
const MOVING_CLASS = "pawn--moving";
const TARGET_CLASS = "board__stop--target";

const keyOf = (campId, pawn) => `${campId}:${pawn}`;

/**
 * @param {HTMLElement} board
 * @param {Array<object>} stopModels arrêts du modèle (boardModel.js, `stops`)
 */
export function createPawnLayer(board, stopModels) {
  const models = new Map(stopModels.map((model) => [model.place, model]));
  const stops = new Map(
    [...board.querySelectorAll("[data-place]")].map((stop) => [stop.dataset.place, stop])
  );
  const pawns = new Map();
  let targetStop = null;

  const pawnsAt = (place) => [...pawns.values()].filter((pawn) => pawn.place === place);

  /** Nom accessible, infobulle et disposition d'une case selon son contenu. */
  function refreshStop(place) {
    const stop = stops.get(place);
    const content = pawnsAt(place);
    stop.setAttribute("aria-label", stopLabel(models.get(place), content));
    stop.querySelector(".board__tooltip").textContent = content
      .map((pawn) => pawnName(pawn.characterId, pawn.campId))
      .join("\n");
    // Plusieurs personnages sur une case : rangés en carré (2 × 2, 3 × 3…).
    const columns = Math.max(1, Math.ceil(Math.sqrt(content.length)));
    stop.style.setProperty("--pawn-columns", String(columns));
    stop.style.setProperty("--pawn-lines", String(Math.ceil(content.length / columns)));
    stop.classList.toggle("board__stop--shared", content.length > 1);
    stop.classList.toggle("board__stop--playable", content.some((pawn) => pawn.movable));
  }

  function put(pawn, progress) {
    const previous = pawn.place;
    pawn.progress = progress;
    pawn.place = placeOf(pawn.campId, pawn.pawn, progress);
    if (pawn.place === previous) return;
    stops.get(pawn.place).querySelector(".board__pawns").append(pawn.element);
    if (previous) refreshStop(previous);
    refreshStop(pawn.place);
  }

  function create(campId, { pawn, character }) {
    const element = generateStructure(pawnStructure({ characterId: character, campId }));
    mountIcons(element);
    const created = { campId, pawn, characterId: character, element, movable: false, place: null };
    pawns.set(keyOf(campId, pawn), created);
    return created;
  }

  /** Retire les personnages des camps qui ne jouent plus (joueur parti). */
  function removeAbsent(players) {
    const camps = new Set(players.map((player) => player.camp));
    for (const [key, pawn] of pawns) {
      if (camps.has(pawn.campId)) continue;
      pawns.delete(key);
      pawn.element.remove();
      refreshStop(pawn.place);
    }
  }

  /**
   * Place les personnages selon l'état du serveur, sans animation.
   * @param {object[]} players joueurs qui ont des personnages sur le plateau
   */
  function sync(players) {
    removeAbsent(players);
    for (const player of players) {
      for (const state of player.pawns) {
        const pawn = pawns.get(keyOf(player.camp, state.pawn)) ?? create(player.camp, state);
        put(pawn, state.progress);
      }
    }
  }

  /** Déplace un personnage d'une étape, en le faisant glisser pendant `ms`. */
  function slide(campId, pawnNumber, progress, ms) {
    const pawn = pawns.get(keyOf(campId, pawnNumber));
    if (!pawn) return;
    const from = pawn.element.getBoundingClientRect();
    put(pawn, progress);
    const to = pawn.element.getBoundingClientRect();
    const scale = to.width > 0 ? from.width / to.width : 1;
    const dx = from.left + from.width / 2 - (to.left + to.width / 2);
    const dy = from.top + from.height / 2 - (to.top + to.height / 2);
    // Reste au-dessus des autres jusqu'à stopSliding, pas par pas.
    pawn.element.classList.add(MOVING_CLASS);
    pawn.element.animate(
      [{ transform: `translate(${dx}px, ${dy}px) scale(${scale})` }, { transform: "none" }],
      { duration: ms, easing: "ease-in-out" }
    );
  }

  /** Fin des déplacements : arrête tout glissement, chacun est déjà à sa place. */
  function stopSliding() {
    for (const { element } of pawns.values()) {
      element.getAnimations().forEach((animation) => animation.cancel());
      element.classList.remove(MOVING_CLASS);
    }
  }

  /** Met en évidence les personnages que le serveur déclare jouables. */
  function setMovable(campId, pawnNumbers) {
    for (const pawn of pawns.values()) {
      const movable = pawn.campId === campId && pawnNumbers.includes(pawn.pawn);
      if (movable === pawn.movable) continue;
      pawn.movable = movable;
      pawn.element.classList.toggle(MOVABLE_CLASS, movable);
      refreshStop(pawn.place);
    }
  }

  /** Personnages jouables d'une case. */
  const movableAt = (stop) => pawnsAt(stop.dataset.place).filter((pawn) => pawn.movable);

  /** Montre (ou retire, avec null) la case d'arrivée en aperçu. */
  function showTarget(place) {
    targetStop?.classList.remove(TARGET_CLASS);
    targetStop = place ? stops.get(place) : null;
    targetStop?.classList.add(TARGET_CLASS);
  }

  return { sync, slide, stopSliding, setMovable, movableAt, showTarget };
}
