// File des mises à jour : joue les événements un par un, dans l'ordre, puis
// affiche l'état du serveur, qui a toujours le dernier mot. Si l'onglet est
// caché, si les animations sont réduites ou si la file prend du retard, les
// événements sont seulement racontés et l'état est affiché tout de suite.

import {
  ANIMATION_BACKLOG_MAX_MS,
  DICE_ROLL_ANIMATION_MS,
  PAWN_CAPTURE_MS,
  PAWN_POWER_MS,
  PAWN_STEP_MS,
} from "../config/constants.js";
import { progressSteps } from "../board/pawnPath.js";
import { trapHitMs } from "../traps/trapHit.js";

/**
 * Un personnage glisse d'un seul geste : pouvoir (le Vol à la tire ne déplace
 * personne, et la nuit on ne voit pas qui un coup à l'aveugle ou un Échange caché
 * déplace : `target` null), Poussée de force ou recul d'une Case à pics. L'attente de la fenêtre
 * d'un piège tombé sur moi n'est pas comptée : c'est le joueur qui la ferme.
 */
const isSlide = (event) => (event.type === "powerUsed" && event.power !== "steal" && event.target !== null)
  || (event.type === "cardPlayed" && event.card === "forcePush")
  || (event.type === "trapTriggered" && event.to !== event.from);

/** Durée des animations d'une liste d'événements. */
export function animationDuration(events) {
  return events.reduce((total, event) => {
    if (event.type === "rolled") return total + DICE_ROLL_ANIMATION_MS;
    // Piège : la chute ou le tremblement, puis le recul éventuel (plus bas).
    const hitTime = event.type === "trapTriggered" ? trapHitMs(event) : 0;
    const captureTime = event.captured?.length > 0 ? PAWN_CAPTURE_MS : 0;
    if (isSlide(event)) return total + hitTime + PAWN_POWER_MS + captureTime;
    // Déplacement caché par la nuit : rien n'est animé.
    if (event.type !== "moved" || event.hidden) return total + hitTime;
    return total + progressSteps(event.from, event.to, event.bounced).length * PAWN_STEP_MS
      + captureTime;
  }, 0);
}

/**
 * @param {{
 *   canAnimate: () => boolean,
 *   begin: () => void,
 *   animate: (event: object, update: object, signal: AbortSignal) => Promise<void>,
 *   report: (event: object, update: object) => void,
 *   settle: (update: object, isLatest: boolean) => void,
 *   dispose?: () => void
 * }} view begin : bloque les commandes ; report : raconte un événement ;
 *   settle : affiche l'état (isLatest : rien d'autre n'attend) ; dispose : libère ce
 *   que la vue attend encore
 */
export function createEventPlayer(view) {
  const queue = [];
  let running = false;
  let disposed = false;
  let controller = new AbortController();

  const isLate = (update) =>
    [update, ...queue].reduce((total, { events }) => total + animationDuration(events), 0)
      > ANIMATION_BACKLOG_MAX_MS;

  async function playUpdate(update) {
    const { signal } = controller;
    const animated = view.canAnimate() && !isLate(update);
    // Une animation ou un récit en erreur ne bloque ni les événements suivants (ils sont
    // quand même racontés) ni les commandes : l'état du serveur est affiché à la fin.
    for (const event of update.events) {
      if (animated && !signal.aborted) {
        try {
          await view.animate(event, update, signal);
        } catch (error) {
          console.error(error);
        }
        if (disposed) return;
      }
      try {
        view.report(event, update);
      } catch (error) {
        console.error(error);
      }
    }
    view.settle(update, queue.length === 0);
  }

  async function run() {
    running = true;
    while (queue.length > 0 && !disposed) {
      view.begin();
      try {
        await playUpdate(queue.shift());
      } catch (error) {
        // Une erreur d'affichage de l'état ne doit pas bloquer les mises à jour suivantes.
        console.error(error);
      }
    }
    running = false;
  }

  /** Ajoute une mise à jour ; la file démarre seule. */
  function push(update) {
    if (disposed) return;
    queue.push(update);
    if (!running) run();
  }

  /** Termine tout de suite l'animation en cours (onglet caché). */
  function skip() {
    controller.abort();
    controller = new AbortController();
  }

  function dispose() {
    disposed = true;
    queue.length = 0;
    controller.abort();
    view.dispose?.();
  }

  return { push, skip, dispose };
}
