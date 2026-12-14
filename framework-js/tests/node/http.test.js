// Client HTTP, contre un vrai petit serveur local.

import { createServer } from "node:http";
import { HttpClient, NetworkError, ResponseError, TimeoutError } from "../../src/framework.js";
import { equal, fails, isTrue, test, wait } from "../testTools.js";

/** Lance un serveur, exécute `check`, arrête tout. answer(request, body, numéro de la demande) → [statut, contenu, type] */
async function withServer(answer, check) {
  const received = [];
  const server = createServer(async (request, response) => {
    let body = "";
    for await (const chunk of request) body += chunk;
    received.push({ method: request.method, url: request.url, headers: request.headers, body });
    const result = await answer(received.length);
    if (result === "coupé") {
      response.destroy();
      return;
    }
    const [status, content = "", type = "application/json"] = result;
    response.writeHead(status, { "Content-Type": type }).end(content);
  });
  await new Promise((resolve) => server.listen(0, "127.0.0.1", resolve));
  try {
    const baseUrl = `http://127.0.0.1:${server.address().port}`;
    await check((options) => new HttpClient({ baseUrl, retryDelay: 10, ...options }), received);
  } finally {
    server.closeAllConnections();
    server.close();
  }
}

test("HTTP : JSON envoyé et reçu, en-têtes communs et propres à la demande", () =>
  withServer(() => [200, '{"id":1}'], async (client, received) => {
    const http = client({ headers: { "X-App": "a" } });
    equal(await http.post("/items", { name: "é" }, { headers: { Authorization: "Bearer t" } }), { id: 1 });
    const { method, url, headers, body } = received[0];
    equal([method, url, body], ["POST", "/items", '{"name":"é"}']);
    equal([headers["content-type"], headers["x-app"], headers.authorization], ["application/json", "a", "Bearer t"]);
    await http.get("/items");
    equal([received[1].method, received[1].headers["content-type"]], ["GET", undefined]);
  }));

test("HTTP : réponse vide, texte, JSON illisible", () =>
  withServer((count) => [[204], [200, "bonjour", "text/plain"], [200, "{oups"]][count - 1], async (client) => {
    const http = client();
    equal(await http.delete("/a"), null);
    equal(await http.get("/b"), "bonjour");
    const error = await fails(() => http.get("/c"), "illisible");
    isTrue(error instanceof ResponseError, "ResponseError");
  }));

test("HTTP : une erreur du serveur donne son statut et son contenu, sans nouvel essai", () =>
  withServer(() => [422, '{"error":"nom"}'], async (client, received) => {
    const error = await fails(() => client().get("/a"), "422");
    isTrue(error instanceof ResponseError, "ResponseError");
    equal([error.status, error.body], [422, { error: "nom" }]);
    equal(received.length, 1);
  }));

test("HTTP : GET réessayé après une coupure ou un 503", () =>
  withServer((count) => ["coupé", [503], [200, '"ok"']][count - 1], async (client, received) => {
    equal(await client().get("/a"), "ok");
    equal(received.length, 3);
  }));

test("HTTP : nombre d'essais limité", () =>
  withServer(() => [503], async (client, received) => {
    await fails(() => client({ retries: 1 }).get("/a"), "503");
    equal(received.length, 2);
  }));

test("HTTP : POST jamais répété, sauf demande explicite", () =>
  withServer((count) => (count < 3 ? "coupé" : [200, "1"]), async (client, received) => {
    const error = await fails(() => client().post("/a", {}), "injoignable");
    isTrue(error instanceof NetworkError, "NetworkError");
    equal(received.length, 1);
    equal(await client().post("/a", {}, { retries: 1 }), 1);
    equal(received.length, 3);
  }));

test("HTTP : corps impossible à écrire en JSON, signalé sans rien envoyer", () =>
  withServer(() => [200, "1"], async (client, received) => {
    const loop = {};
    loop.self = loop;
    for (const body of [loop, 10n, () => {}]) {
      const error = await fails(() => client().post("/a", body), "ne peut pas être écrit en JSON");
      equal(error.name, "TypeError");
    }
    equal(received.length, 0);
  }));

test("HTTP : délai maximal", () =>
  withServer(() => wait(300).then(() => [200, "1"]), async (client) => {
    const start = performance.now();
    const error = await fails(() => client({ timeout: 40, retries: 0 }).get("/a"), "40 ms");
    isTrue(error instanceof TimeoutError, "TimeoutError");
    isTrue(performance.now() - start < 250, "sans attendre la réponse");
  }));

test("HTTP : annulation pendant l'attente, et entre deux essais", () =>
  withServer((count) => (count === 1 ? wait(300).then(() => [200]) : [503]), async (client, received) => {
    const first = new AbortController();
    setTimeout(() => first.abort(), 20);
    equal((await fails(() => client().get("/a", { signal: first.signal }), "abort")).name, "AbortError");
    const second = new AbortController();
    setTimeout(() => second.abort(), 60);
    const http = client({ retryDelay: 5000 });
    equal((await fails(() => http.get("/a", { signal: second.signal }), "abort")).name, "AbortError");
    equal(received.length, 2);
  }));

test("HTTP : réglages vérifiés à la construction", async () => {
  await fails(() => new HttpClient({ timeout: "10" }), "HttpClient — timeout : type attendu number, reçu string");
  await fails(() => new HttpClient({ timeOut: 10 }), "réglage inconnu « timeOut »");
  for (const timeout of [NaN, -1, Infinity, 0]) {
    await fails(() => new HttpClient({ timeout }), `HttpClient — timeout : nombre attendu, 1 ou plus, reçu ${timeout}`);
  }
  await fails(() => new HttpClient({ retries: -1 }), "HttpClient — retries : nombre attendu, 0 ou plus, reçu -1");
  await fails(() => new HttpClient().get("/a", { timeout: NaN }), "HttpClient — timeout");
});
