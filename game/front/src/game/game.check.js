// Contrôle de la file d'événements, sans navigateur. La synchronisation a son
// propre fichier (gameSync.check.js). Lancement depuis la racine du projet :
//   node game/front/src/game/game.check.js

import assert from "node:assert/strict";
import { animationDuration, createEventPlayer } from "./eventPlayer.js";
import {
  DICE_ROLL_ANIMATION_MS, PAWN_CAPTURE_MS, PAWN_POWER_MS, PAWN_STEP_MS, TRAP_FALL_MS, TRAP_SHAKE_MS,
} from "../config/constants.js";

let passed = 0;
async function check(description, test) {
  await test();
  passed += 1;
  console.log(`OK  ${description}`);
}

const tick = () => new Promise((resolve) => setImmediate(resolve));

const move = (from, to, captured = [], bounced = false) => ({ type: "moved", from, to, bounced, captured });

await check("durée d'animation : dé, une durée par case, retour d'un capturé", () => {
  assert.equal(animationDuration([{ type: "rolled" }]), DICE_ROLL_ANIMATION_MS);
  assert.equal(animationDuration([move(3, 7)]), 4 * PAWN_STEP_MS);
  assert.equal(animationDuration([move(null, 0), move(3, 5, [{}])]), 3 * PAWN_STEP_MS + PAWN_CAPTURE_MS);
  // Recul : toutes les cases comptent, même s'il revient d'où il vient.
  assert.equal(animationDuration([move(51, 51, [], true)]), 6 * PAWN_STEP_MS);
  assert.equal(animationDuration([move(51, 52, [], true)]), 5 * PAWN_STEP_MS);
  assert.equal(animationDuration([move(54, 49, [], true)]), 5 * PAWN_STEP_MS);
  assert.equal(animationDuration([{ type: "joined" }]), 0);
});

await check("durée d'animation d'un piège : la chute ; le tremblement puis le recul", () => {
  const trap = (card, from, to) => ({ type: "trapTriggered", card, from, to, turnLost: card === "pitTrap" });
  assert.equal(animationDuration([trap("pitTrap", 20, 20)]), TRAP_FALL_MS);
  assert.equal(animationDuration([trap("spikeTrap", 20, 15)]), TRAP_SHAKE_MS + PAWN_POWER_MS);
  assert.equal(animationDuration([move(17, 20), trap("pitTrap", 20, 20)]), 3 * PAWN_STEP_MS + TRAP_FALL_MS);
});

/** File d'événements dont chaque animation se termine au tour suivant. */
function recorder({ canAnimate = true } = {}) {
  const log = [];
  const player = createEventPlayer({
    canAnimate: () => canAnimate,
    begin: () => log.push("début"),
    animate: async (event) => { log.push(`anime ${event.id}`); await tick(); },
    report: (event) => log.push(`dit ${event.id}`),
    settle: (update, isLatest) => log.push(`état ${update.game.version}${isLatest ? " final" : ""}`),
  });
  return { log, player };
}
const update = (version, ...ids) => ({ game: { version }, events: ids.map((id) => ({ type: "rolled", id })) });

await check("file jouée dans l'ordre, l'état après ses événements", async () => {
  const { log, player } = recorder();
  player.push(update(1, "a", "b"));
  player.push(update(2, "c"));
  for (let i = 0; i < 8; i++) await tick();
  assert.deepEqual(log, ["début", "anime a", "dit a", "anime b", "dit b", "état 1",
    "début", "anime c", "dit c", "état 2 final"]);
});

await check("animations réduites ou file trop longue : événements racontés, état direct", async () => {
  const reduced = recorder({ canAnimate: false });
  reduced.player.push(update(1, "a"));
  assert.deepEqual(reduced.log, ["début", "dit a", "état 1 final"]);
  const late = recorder();
  late.player.push(update(1, ...Array(20).fill("x")));
  await tick();
  assert.ok(!late.log.includes("anime x"));
  assert.equal(late.log.at(-1), "état 1 final");
});

await check("onglet caché pendant une animation : la suite n'est plus animée", async () => {
  const { log, player } = recorder();
  player.push(update(1, "a", "b"));
  player.skip();
  await tick();
  await tick();
  assert.deepEqual(log, ["début", "anime a", "dit a", "dit b", "état 1 final"]);
});

await check("animation ou récit en erreur : la suite est racontée, l'état affiché", async () => {
  const log = [];
  const errors = [];
  const consoleError = console.error;
  console.error = (error) => errors.push(error.message);
  try {
    const player = createEventPlayer({
      canAnimate: () => true,
      begin: () => log.push("début"),
      animate: async (event) => { if (event.id === "a") throw new Error("animation cassée"); },
      report: (event) => {
        if (event.id === "c") throw new Error("récit cassé");
        log.push(`dit ${event.id}`);
      },
      settle: (update, isLatest) => log.push(`état ${update.game.version}${isLatest ? " final" : ""}`),
    });
    player.push(update(1, "a", "b"));
    player.push(update(2, "c", "d"));
    for (let i = 0; i < 8; i++) await tick();
  } finally {
    console.error = consoleError;
  }
  // L'animation de « a » échoue : « a » puis « b » sont quand même racontés ; le récit
  // de « c » échoue : « d » est quand même raconté.
  assert.deepEqual(log, ["début", "dit a", "dit b", "état 1", "début", "dit d", "état 2 final"]);
  assert.deepEqual(errors, ["animation cassée", "récit cassé"]);
});

console.log(`\n${passed} vérifications réussies.`);
