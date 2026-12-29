// Contrôle de la durée de vie des messages de panneau, sans navigateur ni serveur.
//   node game/front/src/ui/panelMessage.check.js

import assert from "node:assert/strict";
import { ApiError, ServerUnreachableError } from "../api/apiErrors.js";
import { errorMessage, messageText, panelMessage } from "./panelMessage.js";

let passed = 0;
function check(description, test) {
  test();
  passed += 1;
  console.log(`OK  ${description}`);
}

check("pas de message : rien à afficher", () => {
  assert.equal(messageText(null, 4, 0), null);
});

check("message simple : jusqu'à ce que la partie avance", () => {
  const message = panelMessage("Lien copié.", 4);
  assert.equal(messageText(message, 4, 0), "Lien copié.");
  assert.equal(messageText(message, 4, 1), "Lien copié.");
  assert.equal(messageText(message, 5, 0), null);
});

check("refus du serveur : garde son texte au retour de la connexion", () => {
  const message = errorMessage(new ApiError(403, "NOT_YOUR_TURN"), 4, 2);
  assert.equal(message.text, "Ce n'est plus votre tour.");
  assert.equal(messageText(message, 4, 3), message.text);
  assert.equal(messageText(message, 5, 2), null);
});

check("panne : effacé au retour de la connexion", () => {
  const message = errorMessage(new ServerUnreachableError("coupé"), 4, 2);
  assert.match(messageText(message, 4, 2), /ne répond pas/);
  assert.equal(messageText(message, 4, 3), null);
});

check("refus sans alarme (la partie a avancé) : aucun message", () => {
  assert.equal(errorMessage(new ApiError(409, "STALE_VERSION"), 4, 0), null);
});

console.log(`\n${passed} vérifications réussies.`);
