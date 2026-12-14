import { unmount } from "../../src/framework.js";

/** Donne à `check` un conteneur vide placé dans la page, nettoyé ensuite. */
export async function onStage(check) {
  const root = document.createElement("div");
  document.getElementById("stage").append(root);
  try {
    await check(root);
  } finally {
    unmount(root);
    root.remove();
  }
}
