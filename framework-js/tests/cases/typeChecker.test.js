import { assertType, findTypeError, typeCheck } from "../../src/framework.js";
import { equal, fails, test } from "../testTools.js";

test("type_checker : type simple", () => {
  equal(typeCheck(12, { type: "number" }), true);
  equal(typeCheck("12", { type: "number" }), false);
  equal(typeCheck(12, "number"), true, "raccourci");
  equal(typeCheck(null, "object"), false, "null n'est pas un objet");
  equal(typeCheck(null, "null"), true);
  equal(typeCheck([], "object"), false, "un tableau n'est pas un objet");
  equal(typeCheck([], "array"), true);
  equal(typeCheck(() => {}, "function"), true);
  equal(typeCheck(undefined, "undefined"), true);
});

test("type_checker : value et enum, comparées par contenu", () => {
  equal(typeCheck("foo", { type: "string", value: "foo" }), true);
  equal(typeCheck("bar", { type: "string", value: "foo" }), false);
  equal(typeCheck({ a: [1, 2] }, { value: { a: [1, 2] } }), true);
  equal(typeCheck({ a: [1, 3] }, { value: { a: [1, 2] } }), false);
  equal(typeCheck(3, { enum: ["foo", "bar", 3] }), true);
  equal(typeCheck("3", { enum: ["foo", "bar", 3] }), false);
  equal(typeCheck(new Date(1), { value: new Date(2) }), false, "dates différentes");
  equal(typeCheck(new Date(1), { value: new Date(1) }), true, "dates égales");
  equal(typeCheck(new Map([[1, 2]]), { value: new Map() }), false, "autres objets : le même objet");
});

test("type_checker : properties d'un objet, récursif", () => {
  const author = { type: "object", properties: { name: { type: "string" }, role: { enum: ["admin", "reader"] } } };
  const conf = { type: "object", properties: { id: "number", author } };
  equal(typeCheck({ id: 1, author: { name: "Ada", role: "admin" } }, conf), true);
  equal(findTypeError({ id: 1, author: { name: 5, role: "admin" } }, conf), "author.name : type attendu string, reçu number");
  equal(findTypeError({ id: 1, author: { name: "Ada", role: "x" } }, conf), 'author.role : valeur attendue parmi ["admin","reader"]');
  equal(findTypeError({ author: {} }, conf), "id : type attendu number, reçu undefined", "propriété absente");
});

test("type_checker : properties d'un tableau (exemple du cours)", () => {
  const conf = { type: "array", properties: ["boolean"] };
  equal(typeCheck([true, false], conf), true);
  equal(typeCheck([], conf), true);
  equal(findTypeError([true, 1], conf), "[1] : type attendu boolean, reçu number");
  equal(typeCheck([1, "a"], { type: "array", properties: ["number", "string"] }), true, "plusieurs confs");
  const items = { type: "array", properties: [{ type: "object", properties: { title: "string" } }] };
  equal(
    findTypeError({ items: [{ title: "a" }, { title: 2 }] }, { type: "object", properties: { items } }),
    "items[1].title : type attendu string, reçu number"
  );
});

test("type_checker : optional et plusieurs types", () => {
  const optional = { type: "object", properties: { a: { type: "string", optional: true } } };
  equal(typeCheck({}, optional), true);
  equal(typeCheck({ a: 1 }, optional), false);
  const nullable = { type: ["object", "null"], properties: { a: "string" } };
  equal(typeCheck(null, nullable), true);
  equal(typeCheck({ a: 1 }, nullable), false);
  equal(typeCheck("texte", { properties: { a: "string" } }), false, "properties sans type");
});

test("type_checker : une conf mal écrite est signalée", async () => {
  await fails(() => typeCheck(1, { tpye: "number" }), "clé de conf inconnue « tpye »");
  await fails(() => typeCheck(1, "nombre"), "type inconnu « nombre »");
  await fails(() => typeCheck(1, null), "une conf est un texte ou un objet");
  await fails(() => assertType(1, "string", "Exemple"), "Exemple — valeur : type attendu string, reçu number.");
});
