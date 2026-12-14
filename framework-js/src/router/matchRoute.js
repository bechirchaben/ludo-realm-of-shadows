// Trouve la route d'une adresse. Module pur : aucun accès à la page.

/** "/articles/12/" → ["articles", "12"] : les « / » en trop ne comptent pas. */
const segmentsOf = (path) => path.split("/").filter((segment) => segment !== "");

/** "%C3%A9t%C3%A9" → "été" ; une adresse mal écrite est gardée telle quelle. */
function decode(segment) {
  try {
    return decodeURIComponent(segment);
  } catch {
    return segment;
  }
}

/** @returns {object|null} les paramètres, ou null si l'adresse ne correspond pas */
function matchPattern(pattern, segments) {
  const expected = segmentsOf(pattern);
  if (expected.length !== segments.length) return null;
  const params = {};
  for (const [index, segment] of expected.entries()) {
    if (segment.startsWith(":")) params[segment.slice(1)] = segments[index];
    else if (segment !== segments[index]) return null;
  }
  return params;
}

/**
 * Une route écrite en entier (/articles/new) passe avant une route à paramètre
 * (/articles/:id) ; entre deux routes à paramètre, la première déclarée gagne.
 * @param {object} routes chemin → route ; "*" : page introuvable
 * @param {string} path ex. "/articles/12"
 * @returns {{route: unknown, params: object}}
 */
export default function matchRoute(routes, path) {
  const segments = segmentsOf(path).map(decode);
  const patterns = Object.keys(routes).filter((pattern) => pattern !== "*");
  const exactFirst = [
    ...patterns.filter((pattern) => !pattern.includes(":")),
    ...patterns.filter((pattern) => pattern.includes(":")),
  ];
  for (const pattern of exactFirst) {
    const params = matchPattern(pattern, segments);
    if (params) return { route: routes[pattern], params };
  }
  return { route: routes["*"], params: {} };
}
