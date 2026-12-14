// Outils de test maison, utilisables avec Node et dans un navigateur.

const tests = [];

/** Déclare une vérification. @param {() => void|Promise<void>} check lève une erreur si elle échoue */
export function test(name, check) {
  tests.push({ name, check });
}

/** Lance tout, dans l'ordre. @returns {Promise<{name: string, error: unknown}[]>} */
export async function runTests() {
  const results = [];
  for (const { name, check } of tests) {
    try {
      await check();
      results.push({ name, error: null });
    } catch (error) {
      results.push({ name, error });
    }
  }
  return results;
}

/** Compare par contenu : deux tableaux ou objets de mêmes valeurs sont égaux. */
export function equal(actual, expected, subject = "valeur") {
  const [got, wanted] = [JSON.stringify(actual), JSON.stringify(expected)];
  if (got !== wanted) throw new Error(`${subject} : attendu ${wanted}, obtenu ${got}`);
}

export function isTrue(condition, subject) {
  if (condition !== true) throw new Error(`${subject} : attendu true, obtenu ${condition}`);
}

/** L'action doit lever une erreur dont le message contient `text`. */
export async function fails(action, text) {
  let error = null;
  try {
    await action();
  } catch (caught) {
    error = caught;
  }
  if (!error) throw new Error(`erreur attendue : ${text}`);
  if (!String(error.message).includes(text)) throw new Error(`erreur attendue : ${text}, obtenue : ${error.message}`);
  return error;
}

export const wait = (delay) => new Promise((resolve) => setTimeout(resolve, delay));

/** Les rendus demandés par setState sont faits quand cette promesse se résout. */
export const rendered = () => Promise.resolve();

/** Conteneur vide, hors de la page (assez pour tout ce qui ne dépend pas du focus). */
export const newRoot = () => document.createElement("div");

const VISIBLE_PROPERTIES = ["value", "checked", "selected"];

/** Contenu d'un élément en texte, pour comparer deux affichages. */
export function htmlOf(node) {
  if (node.nodeType === 3) return node.data;
  const attributes = [...node.attributes].map(({ name, value }) => ` ${name}="${value}"`).sort().join("");
  const properties = ["INPUT", "TEXTAREA", "SELECT", "OPTION"].includes(node.tagName)
    ? VISIBLE_PROPERTIES.filter((name) => name in node).map((name) => ` .${name}=${node[name]}`).join("")
    : "";
  return `<${node.localName}${attributes}${properties}>${contentOf(node)}</${node.localName}>`;
}

export const contentOf = (node) => [...node.childNodes].map(htmlOf).join("");

/**
 * Première erreur signalée en dehors de tout appel pendant `action` (Node :
 * uncaughtException ; navigateur : événement error).
 */
export async function reportedError(action) {
  const isNode = typeof process !== "undefined";
  let reported = null;
  const keep = (event) => {
    reported ??= isNode ? event : event.error;
    if (!isNode) event.preventDefault();
  };
  if (isNode) process.on("uncaughtException", keep);
  else window.addEventListener("error", keep);
  await action();
  await wait(1);
  if (isNode) process.off("uncaughtException", keep);
  else window.removeEventListener("error", keep);
  return reported;
}

/** Suite de nombres toujours identique pour une même graine : un échec se rejoue. */
export function randomFrom(seed) {
  let state = seed;
  return (max) => {
    state = (state * 1103515245 + 12345) % 2147483648;
    return Math.floor((state / 2147483648) * max);
  };
}
