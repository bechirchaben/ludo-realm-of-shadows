// Vérification de types (« type_checker », version 3), récursive.
//
// Une conf décrit la valeur attendue :
//   "number"                                        raccourci de { type: "number" }
//   { type: "string" }                              type
//   { type: ["string", "null"] }                    plusieurs types possibles
//   { value: 12 }                                   valeur exacte
//   { enum: ["oui", "non"] }                        une valeur parmi une liste
//   { type: "object", properties: { id: "number" } }   une conf par propriété
//   { type: "array", properties: ["boolean"] }      conf des éléments (s'il y en a
//                                                   plusieurs : l'une d'elles)
//   { type: "string", optional: true }              undefined est accepté aussi
//
// Une propriété en trop dans un objet est acceptée : seul ce qui est décrit est
// vérifié. NaN est de type "number", comme avec typeof.

const TYPES = [
  "string", "number", "boolean", "object", "array", "function", "null", "undefined", "symbol", "bigint",
];
const CONF_KEYS = ["type", "value", "enum", "properties", "optional"];

const asList = (value) => (Array.isArray(value) ? value : [value]);

/** Comme typeof, mais "null" et "array" ne sont pas confondus avec "object". */
function typeOf(value) {
  if (value === null) return "null";
  if (Array.isArray(value)) return "array";
  return typeof value;
}

/** Objet écrit { … } ou tableau : son contenu est dans ses clés. */
const isPlain = (value) =>
  Array.isArray(value) || (typeOf(value) === "object" && Object.getPrototypeOf(value) === Object.prototype);

/**
 * Égalité de contenu : { a: 1 } est égal à un autre { a: 1 }, une date à une autre
 * du même instant. Les autres objets (Map, classe…) ne sont égaux qu'à eux-mêmes.
 */
function isSame(a, b) {
  if (Object.is(a, b)) return true;
  if (a instanceof Date && b instanceof Date) return a.getTime() === b.getTime();
  if (!isPlain(a) || !isPlain(b) || Array.isArray(a) !== Array.isArray(b)) return false;
  const keys = Object.keys(a);
  return keys.length === Object.keys(b).length
    && keys.every((key) => Object.hasOwn(b, key) && isSame(a[key], b[key]));
}

/** Une faute de frappe dans une conf ne doit pas désactiver la vérification. */
function readConf(conf) {
  const rules = typeof conf === "string" ? { type: conf } : conf;
  if (typeOf(rules) !== "object") throw new TypeError("type_checker : une conf est un texte ou un objet.");
  const unknownKey = Object.keys(rules).find((key) => !CONF_KEYS.includes(key));
  if (unknownKey) throw new TypeError(`type_checker : clé de conf inconnue « ${unknownKey} ».`);
  const unknownType = asList(rules.type ?? []).find((type) => !TYPES.includes(type));
  if (unknownType) throw new TypeError(`type_checker : type inconnu « ${unknownType} ».`);
  return rules;
}

function findPropertyError(object, properties, path) {
  for (const [name, conf] of Object.entries(properties)) {
    const error = findTypeError(object[name], conf, path ? `${path}.${name}` : name);
    if (error) return error;
  }
  return null;
}

function findItemError(array, confs, path) {
  for (const [index, item] of array.entries()) {
    const errors = confs.map((conf) => findTypeError(item, conf, `${path}[${index}]`));
    if (errors.length > 0 && errors.every(Boolean)) return errors[0];
  }
  return null;
}

/**
 * Cherche la première erreur.
 * @param {unknown} value
 * @param {string|object} conf
 * @param {string} path où l'on est dans la valeur, pour un message précis
 * @returns {string|null} ex. "items[2].title : type attendu string, reçu number"
 */
export function findTypeError(value, conf, path = "") {
  const rules = readConf(conf);
  const type = typeOf(value);
  const where = path || "valeur";

  if (rules.optional && value === undefined) return null;
  if (rules.type !== undefined && !asList(rules.type).includes(type)) {
    return `${where} : type attendu ${asList(rules.type).join(" ou ")}, reçu ${type}`;
  }
  if (Object.hasOwn(rules, "value") && !isSame(value, rules.value)) {
    return `${where} : valeur attendue ${JSON.stringify(rules.value)}`;
  }
  if (rules.enum && !rules.enum.some((allowed) => isSame(value, allowed))) {
    return `${where} : valeur attendue parmi ${JSON.stringify(rules.enum)}`;
  }
  if (rules.properties) {
    if (type === "object") return findPropertyError(value, rules.properties, path);
    if (type === "array") return findItemError(value, asList(rules.properties), path);
    // Ni objet ni tableau : accepté seulement si `type` l'a permis (ex. "null").
    if (rules.type === undefined) return `${where} : type attendu object ou array, reçu ${type}`;
  }
  return null;
}

/** La valeur respecte-t-elle la conf ? (la fonction du cours) */
export function typeCheck(value, conf) {
  return findTypeError(value, conf) === null;
}

/**
 * Lève une erreur si la valeur ne respecte pas la conf.
 * @param {string} owner qui vérifie, pour commencer le message
 */
export function assertType(value, conf, owner) {
  const error = findTypeError(value, conf);
  if (error) throw new TypeError(`${owner} — ${error}.`);
}
