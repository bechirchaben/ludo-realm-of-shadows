// Petit serveur de développement : node framework-js/serve.js [port]
//
// Donne les fichiers de framework-js/ et, pour toute autre adresse, la page
// d'exemple : recharger /articles/2 fonctionne, comme l'attend BrowserRouter.

import { createReadStream, existsSync, statSync } from "node:fs";
import { createServer } from "node:http";
import path from "node:path";

const PORT = Number(process.argv[2] ?? 8140);
const ROOT = import.meta.dirname;
const PREFIX = "/framework-js/";
const EXAMPLE_PAGE = path.join(ROOT, "src", "index.html");

const TYPES = {
  ".html": "text/html; charset=utf-8",
  ".js": "text/javascript; charset=utf-8",
  ".json": "application/json; charset=utf-8",
};

/** Fichier demandé, ou null s'il n'existe pas ou sort du dossier. */
function findFile(pathname) {
  const file = path.join(ROOT, pathname.slice(PREFIX.length));
  const isInside = file.startsWith(ROOT + path.sep);
  return isInside && existsSync(file) && statSync(file).isFile() ? file : null;
}

/** Chemin demandé, ou null si l'adresse est mal écrite (« // » par exemple). */
function readPath(url) {
  try {
    return new URL(url, "http://localhost").pathname;
  } catch {
    return null;
  }
}

createServer((request, response) => {
  const pathname = readPath(request.url);
  if (pathname === null) {
    response.writeHead(400).end();
    return;
  }
  const file = pathname.startsWith(PREFIX) ? findFile(pathname) : EXAMPLE_PAGE;
  if (!file) {
    response.writeHead(404).end();
    return;
  }
  response.writeHead(200, {
    "Content-Type": TYPES[path.extname(file)] ?? "text/plain; charset=utf-8",
    "Cache-Control": "no-cache",
  });
  createReadStream(file).pipe(response);
}).listen(PORT, "127.0.0.1", () => {
  console.log(`Exemples : http://localhost:${PORT}/`);
  console.log(`Tests    : http://localhost:${PORT}${PREFIX}tests/index.html`);
});
