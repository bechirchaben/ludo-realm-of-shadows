// Les trois façons dont une demande HTTP peut échouer. Une application les
// distingue avec instanceof pour choisir son message.
//
// Une demande annulée par l'application n'est pas un échec : elle est rejetée
// avec la raison du signal (une erreur nommée "AbortError"), comme avec fetch.

/** Le serveur n'a pas pu être joint, ou la connexion a été coupée. */
export class NetworkError extends Error {
  constructor(cause) {
    super("Le serveur est injoignable.", { cause });
    this.name = "NetworkError";
  }
}

/** Le serveur n'a pas répondu dans le délai maximal. */
export class TimeoutError extends Error {
  /** @param {number} delay délai dépassé, en ms */
  constructor(delay) {
    super(`Le serveur n'a pas répondu en ${delay} ms.`);
    this.name = "TimeoutError";
  }
}

/** Le serveur a répondu, mais par une erreur ou par un contenu illisible. */
export class ResponseError extends Error {
  /**
   * @param {number} status code HTTP, ex. 404
   * @param {unknown} body contenu de la réponse : JSON déjà lu, texte, ou null
   */
  constructor(status, body, message = `Le serveur a répondu par une erreur ${status}.`) {
    super(message);
    this.name = "ResponseError";
    this.status = status;
    this.body = body;
  }
}
