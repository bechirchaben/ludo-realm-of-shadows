// Applique les propriétés d'une structure à un élément du DOM, en ne touchant
// qu'à ce qui a changé depuis le rendu précédent.
//
// - onClick, onInput…  : gestionnaires d'événements ;
// - value, checked…    : propriétés de l'élément (voir FIELD_PROPERTIES) ;
// - ref                : fonction gérée par core/engine.js ;
// - tout le reste      : attributs (dataFooBar → data-foo-bar).

import { checkAttribute, checkHandler } from "./safety.js";

// L'attribut value d'un champ ne donne que sa valeur de départ. Pour changer
// ce qui est affiché, il faut écrire la propriété de l'élément.
const FIELD_PROPERTIES = ["value", "checked", "selected", "indeterminate"];
const VALUE_TAGS = ["INPUT", "TEXTAREA", "SELECT"];

const isFieldProperty = (element, name) =>
  FIELD_PROPERTIES.includes(name) && (name !== "value" || VALUE_TAGS.includes(element.tagName));

const isAbsent = (value) => value === undefined || value === null || value === false;

// --- Événements -------------------------------------------------------------

// Pour chaque élément : { click: { handler, since }, … }.
const handlersByElement = new WeakMap();

/**
 * Écouteur unique, partagé par tous les éléments : il cherche le gestionnaire
 * actuel. Changer de gestionnaire à chaque rendu ne coûte donc rien, et ajouter
 * deux fois le même écouteur est sans effet : ils ne s'empilent jamais.
 */
function callHandler(event) {
  const entry = handlersByElement.get(event.currentTarget)?.[event.type];
  // Un rendu peut avoir lieu pendant qu'un clic remonte vers les parents. Un
  // gestionnaire posé par ce rendu ne doit pas recevoir ce clic, plus ancien
  // que lui : le bouton « Ouvrir » déclencherait aussitôt « Fermer ».
  if (!entry || event.timeStamp < entry.since) return;
  entry.handler.call(event.currentTarget, event);
}

function setHandler(element, name, handler) {
  const type = name.slice(2).toLowerCase();
  if (!handlersByElement.has(element)) handlersByElement.set(element, {});
  const handlers = handlersByElement.get(element);
  if (isAbsent(handler)) {
    delete handlers[type];
    element.removeEventListener(type, callHandler);
    return;
  }
  handlers[type] = { handler, since: handlers[type]?.since ?? performance.now() };
  element.addEventListener(type, callHandler);
}

/** Plus aucun événement pour un élément retiré (un champ retiré reçoit « blur »). */
export function removeHandlers(element) {
  handlersByElement.delete(element);
}

// --- Attributs --------------------------------------------------------------

/** dataFooBar → data-foo-bar ; les autres noms ne changent pas. */
function attributeName(name) {
  if (!/^data[A-Z]/.test(name)) return name;
  return name.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`);
}

/** Texte de l'attribut, ou null s'il faut le retirer. */
function attributeValue(name, value) {
  // Les attributs aria-* attendent "true" ou "false" en toutes lettres.
  if (name.startsWith("aria-") && typeof value === "boolean") return String(value);
  if (isAbsent(value)) return null;
  return value === true ? "" : String(value);
}

function setAttribute(element, propName, propValue) {
  const name = attributeName(propName);
  const value = attributeValue(name, propValue);
  if (value === null) {
    element.removeAttribute(name);
    return;
  }
  element.setAttribute(name, value);
}

const isHandler = (name) => /^on/i.test(name);

function checkProp(name, value) {
  if (isAbsent(value)) return;
  if (isHandler(name)) checkHandler(name, value);
  else checkAttribute(attributeName(name), value);
}

/** Attributs et événements. @param {object} oldProps {} pour un nouvel élément */
export function updateAttributes(element, oldProps, newProps) {
  const names = new Set([...Object.keys(oldProps), ...Object.keys(newProps)]);
  const changed = [...names].filter((name) =>
    name !== "ref" && !isFieldProperty(element, name) && !Object.is(oldProps[name], newProps[name]));
  // Tout vérifier d'abord : une propriété refusée ne laisse pas l'élément à
  // moitié modifié.
  for (const name of changed) checkProp(name, newProps[name]);
  for (const name of changed) {
    if (isHandler(name)) setHandler(element, name, newProps[name]);
    else setAttribute(element, name, newProps[name]);
  }
}

// --- Champs de formulaire ---------------------------------------------------

/**
 * À appeler après les attributs et les enfants : un <select> a besoin de ses
 * options, un champ numérique de ses bornes. On compare avec ce qui est
 * réellement affiché, et on n'écrit que si c'est différent : le curseur de
 * saisie ne bouge pas quand l'état suit ce que tape l'utilisateur.
 */
export function updateFieldProperties(element, oldProps, newProps) {
  for (const name of FIELD_PROPERTIES) {
    const isUsed = (oldProps[name] ?? newProps[name] ?? null) !== null;
    if (!isUsed || !isFieldProperty(element, name)) continue;
    const value = name === "value" ? String(newProps.value ?? "") : Boolean(newProps[name]);
    if (element[name] !== value) element[name] = value;
  }
}
