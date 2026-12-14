// Client HTTP au-dessus de fetch : JSON, délai maximal, nouvelles tentatives,
// annulation, erreurs distinctes (http/httpErrors.js).

import { assertType } from "../utils/typeChecker.js";
import { NetworkError, ResponseError, TimeoutError } from "./httpErrors.js";

const DEFAULTS = {
  baseUrl: "", // début commun de toutes les adresses, ex. "/api"
  headers: {}, // en-têtes envoyés avec chaque demande
  timeout: 10000, // attente maximale d'une tentative, en ms
  retries: 2, // nouvelles tentatives après un échec
  retryDelay: 300, // pause avant la première ; doublée à chaque fois
  fetchOptions: {}, // autres options de fetch, ex. { cache: "no-store" }
};

const DEFAULT_TYPES = {
  baseUrl: "string",
  headers: "object",
  timeout: "number",
  retries: "number",
  retryDelay: "number",
  fetchOptions: "object",
};

// Plus petite valeur acceptée. Un délai de 0 échouerait toujours.
const MINIMUMS = { timeout: 1, retries: 0, retryDelay: 0 };

// Méthodes sans effet sur le serveur. Les autres ne sont jamais répétées sans
// demande explicite : après une coupure, la première a pu être traitée, et une
// création serait faite deux fois.
const SAFE_METHODS = ["GET", "HEAD"];

// Serveur occupé ou en train de redémarrer : réessayer a un sens.
const TEMPORARY_STATUSES = [502, 503, 504];

const isTemporary = (error) =>
  error instanceof NetworkError
  || error instanceof TimeoutError
  || (error instanceof ResponseError && TEMPORARY_STATUSES.includes(error.status));

/** NaN et Infinity sont de type "number" : le type ne suffit pas. */
function checkNumbers(options) {
  for (const [name, minimum] of Object.entries(MINIMUMS)) {
    const value = options[name];
    if (value === undefined || (Number.isFinite(value) && value >= minimum)) continue;
    throw new TypeError(`HttpClient — ${name} : nombre attendu, ${minimum} ou plus, reçu ${value}.`);
  }
}

/** Réglages complets. Une faute de frappe (timeOut) ne doit pas passer inaperçue. */
function readConfig(options) {
  const unknown = Object.keys(options).find((name) => !Object.hasOwn(DEFAULTS, name));
  if (unknown) throw new TypeError(`HttpClient — réglage inconnu « ${unknown} ».`);
  const config = { ...DEFAULTS, ...options };
  assertType(config, { type: "object", properties: DEFAULT_TYPES }, "HttpClient");
  checkNumbers(config);
  return config;
}

/** Corps en JSON, ou undefined s'il n'y en a pas. */
function writeBody(body) {
  if (body === undefined) return undefined;
  let text;
  let cause;
  try {
    text = JSON.stringify(body);
  } catch (error) {
    cause = error; // objet qui se contient lui-même, BigInt…
  }
  if (text === undefined) {
    throw new TypeError("HttpClient — le corps de la demande ne peut pas être écrit en JSON.", { cause });
  }
  return text;
}

/** Attend `delay` ms ; rejette tout de suite si le signal est coupé. */
function pause(delay, signal) {
  return new Promise((resolve, reject) => {
    const cancel = () => {
      clearTimeout(timer);
      reject(signal.reason);
    };
    const timer = setTimeout(() => {
      signal?.removeEventListener("abort", cancel);
      resolve();
    }, delay);
    signal?.addEventListener("abort", cancel, { once: true });
  });
}

/** Contenu d'une réponse : JSON lu, texte, ou null si elle est vide. */
function readContent(response, text) {
  if (text === "") return null;
  if (!response.headers.get("Content-Type")?.includes("json")) return text;
  try {
    return JSON.parse(text);
  } catch {
    throw new ResponseError(response.status, text, "La réponse du serveur est illisible.");
  }
}

export default class HttpClient {
  /** @param {Partial<typeof DEFAULTS>} options */
  constructor(options = {}) {
    this.config = readConfig(options);
  }

  get(path, options) {
    return this.request("GET", path, options);
  }

  post(path, body, options) {
    return this.request("POST", path, { ...options, body });
  }

  put(path, body, options) {
    return this.request("PUT", path, { ...options, body });
  }

  patch(path, body, options) {
    return this.request("PATCH", path, { ...options, body });
  }

  delete(path, options) {
    return this.request("DELETE", path, options);
  }

  /**
   * @param {string} method
   * @param {string} path ajouté à baseUrl ; une donnée y passe par encodeURIComponent
   * @param {{body?: unknown, headers?: object, signal?: AbortSignal, timeout?: number, retries?: number}} options
   *   body : envoyé en JSON ; retries : à donner pour répéter une autre méthode que GET
   * @returns {Promise<unknown>} le contenu de la réponse
   */
  async request(method, path, options = {}) {
    checkNumbers(options);
    const body = writeBody(options.body);
    const { signal, retries = SAFE_METHODS.includes(method) ? this.config.retries : 0 } = options;
    for (let attempt = 0; ; attempt++) {
      try {
        return await this._send(method, path, { ...options, body });
      } catch (error) {
        if (attempt >= retries || !isTemporary(error)) throw error;
        await pause(this.config.retryDelay * 2 ** attempt, signal);
      }
    }
  }

  /** Une seule tentative ; `body` est déjà en JSON. */
  async _send(method, path, { body, headers, signal, timeout = this.config.timeout }) {
    const limit = AbortSignal.timeout(timeout);
    let response;
    let text;
    try {
      response = await fetch(`${this.config.baseUrl}${path}`, {
        ...this.config.fetchOptions,
        method,
        headers: {
          Accept: "application/json",
          ...(body !== undefined && { "Content-Type": "application/json" }),
          ...this.config.headers,
          ...headers,
        },
        body,
        signal: signal ? AbortSignal.any([signal, limit]) : limit,
      });
      // Le délai couvre aussi la lecture : un envoi bloqué en route compte.
      text = await response.text();
    } catch (error) {
      if (signal?.aborted) throw signal.reason;
      throw limit.aborted ? new TimeoutError(timeout) : new NetworkError(error);
    }
    const content = readContent(response, text);
    if (!response.ok) throw new ResponseError(response.status, content);
    return content;
  }
}
