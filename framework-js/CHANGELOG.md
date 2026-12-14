# Changelog — framework-js

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versions : [SemVer](https://semver.org/lang/fr/) · Tags : `js-vX.Y.Z`

## [Non publié]

Point de départ : le mini-framework du cours, repris tel quel.

### Ajouté
- Point d'entrée unique `src/framework.js`.
- Composants : `tag` accepte une fonction ou une classe qui hérite de `Component` (propriétés, état,
  `setState`, `didMount`, `didUpdate`, `willUnmount`).
- `render(élément, structure)` et `unmount(élément)` : DOM virtuel, seules les différences sont changées
  dans la page. Le focus, le curseur de saisie et le défilement sont gardés.
- `key` dans une structure : un élément de liste est déplacé sans être recréé.
- Plusieurs `setState` d'affilée donnent un seul rendu ; une boucle de rendu est arrêtée avec un message.
- Nettoyage automatique au démontage : `this.signal`, `this.after`, `this.every`.
- `propTypes` et `type_checker` (`typeCheck`, `findTypeError`, `assertType`).
- État partagé : `createStore`, et `followStore` pour y relier un composant.
- `HttpClient` : JSON, délai maximal, nouvelles tentatives, annulation, trois sortes d'erreurs ; `loadData`
  donne l'avancement d'une demande à un composant.
- Routeurs : paramètres (`/articles/:id`), gardes d'accès, titre de page, navigation depuis le code, arrêt.
- Structures : nombres, tableaux imbriqués et enfants vides (`null`, `false`) ; éléments SVG ; `ref`.
- Refus de ce qui deviendrait du code : `innerHTML`, `srcdoc`, événement en texte, adresse `javascript:` (aussi
  dans une animation SVG), balise `<script>` (aussi `x:script`).
- Après une erreur de rendu, seul le composant en échec garde son ancien affichage ; le rendu correct suivant
  répare tout, et les composants créés pour rien sont arrêtés.
- Tests (`tests/`), petit serveur de développement (`serve.js`), vues d'exemple `HomePage` et `ArticlePage`.

### Modifié
- Une propriété `null`, `undefined` ou `false` retire l'attribut (avant : écrite en texte, `"null"`) ; `true`
  donne un attribut vide, sauf pour `aria-*`.
- `value`, `checked`, `selected` et `indeterminate` règlent la propriété du champ, plus l'attribut.
- `dataUserName` donne `data-user-name` (avant : `data-username`).
- Les pages des routeurs reçoivent `{ path, params }`, et la route `"*"` est obligatoire.
- `BrowserLink` laisse au navigateur Ctrl + clic et les autres façons d'ouvrir un onglet. `BrowserLink` et `HashLink`
  transmettent les autres propriétés (`class`, `aria-current`…) à la balise `<a>`.
- `removeEventListener` ne retire plus un gestionnaire donné par `onClick` : donner `null` à la place.
- `architecture.md` réécrit ; la note du professeur est gardée telle quelle.

### Corrigé
- Les routeurs ne retiraient jamais leurs écouteurs et supposaient un seul nœud dans le conteneur.
- `Page1Class.js` s'exécute ; `Page1Struct.js` s'utilise aussi au clavier.
- Page d'exemple en français, avec un titre par page.
