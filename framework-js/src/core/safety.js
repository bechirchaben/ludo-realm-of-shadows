// Protection contre les injections (XSS). Un texte devient toujours un nœud
// texte, jamais du HTML ; ici, on refuse les autres chemins par lesquels une
// donnée pourrait devenir du code.

// Attributs dont la valeur serait lue comme du HTML.
const HTML_ATTRIBUTES = ["innerhtml", "outerhtml", "srcdoc"];

// Attributs qui contiennent une adresse que le navigateur peut ouvrir.
const URL_ATTRIBUTES = ["href", "xlink:href", "src", "action", "formaction", "data"];

// Valeurs d'une animation SVG : elle peut les écrire dans un href. `values` en
// contient plusieurs, séparées par « ; ».
const ANIMATION_ATTRIBUTES = ["to", "from", "by", "values"];

/**
 * Une donnée venue du serveur en JSON peut avoir la forme d'une structure
 * ({ tag: "script", … }) : elle ne doit pas pouvoir créer un script. Dans un SVG,
 * « x:script » en est un aussi : seul compte ce qui suit le préfixe.
 */
export function checkTag(tag) {
  if (tag.toLowerCase().split(":").at(-1) === "script") {
    throw new Error("Balise <script> refusée : elle exécuterait son contenu.");
  }
}

/** Le navigateur ignore les espaces et caractères de contrôle d'une adresse. */
const isScriptUrl = (value) =>
  String(value).replace(/[\u0000-\u0020]/g, "").toLowerCase().startsWith("javascript:");

export function checkAttribute(name, value) {
  const lowerName = name.toLowerCase();
  if (HTML_ATTRIBUTES.includes(lowerName)) {
    throw new Error(`Propriété « ${name} » refusée : elle interpréterait du HTML. Utilisez children.`);
  }
  if (typeof value === "object" || typeof value === "function") {
    throw new TypeError(`Propriété « ${name} » : texte, nombre ou booléen attendu, reçu ${typeof value}.`);
  }
  const isRefused = (URL_ATTRIBUTES.includes(lowerName) && isScriptUrl(value))
    || (ANIMATION_ATTRIBUTES.includes(lowerName) && String(value).split(";").some(isScriptUrl));
  if (isRefused) {
    throw new Error(`Adresse javascript: refusée dans « ${name} ».`);
  }
}

/** onclick="du texte" serait exécuté comme du code : seule une fonction passe. */
export function checkHandler(name, value) {
  if (!/^on[A-Z]/.test(name) || typeof value !== "function") {
    throw new TypeError(`Événement « ${name} » : écrivez onClick (avec la majuscule) et donnez une fonction.`);
  }
}
