# Architecture du mini-framework

Un mini-framework front « à la React », en JavaScript natif : modules ES, sans compilation, sans dépendance. Trois idées :

1. **Une vue retourne une structure**, un objet qui décrit l'affichage voulu. Elle ne touche jamais au DOM.
2. **Un moteur compare** la nouvelle structure avec la précédente et ne change dans la page que les différences.
3. **L'état commande l'affichage** : on change l'état avec `setState`, la page suit.

Tout s'importe d'un seul fichier :

```js
import { Component, render, createStore, HttpClient, BrowserRouter } from "./framework.js";
```

## Le cycle de rendu

```
 action (clic, saisie, réponse du serveur, minuterie)
    │
    ▼
 this.setState({ … })          fusionne dans this.state             core/Component.js
    │
    ▼
 file d'attente                plusieurs setState = un seul rendu   core/renderQueue.js
    │  (microtâche : juste après le code en cours)
    ▼
 render()                      nouvelle structure
    │
    ▼
 DOM virtuel                   structure → nœuds, rangés par clé    core/virtualNode.js
    │
    ▼
 comparaison avec l'ancien     même type : on garde l'élément       core/engine.js
    │                          autre type : on le remplace
    ▼
 mise à jour du DOM            seulement ce qui a changé            core/elementProps.js
    │                                                               core/placeChildren.js
    ▼
 didUpdate()                   la page est à jour
```

Le premier affichage suit le même chemin, sans comparaison, et finit par `didMount`.

## Le flux de données

Les données descendent, les demandes remontent.

| Donnée | Où elle vit | Comment la changer |
|---|---|---|
| **État local** : champ en cours de saisie, menu ouvert | `this.state` d'un composant | `this.setState` |
| **Propriétés** : ce que le parent donne à l'enfant | `this.props`, jamais modifiées par l'enfant | l'enfant appelle une fonction reçue du parent |
| **État global** : utilisateur connecté, réglages | un store (`createStore`) | `store.setState`, suivi avec `followStore` |
| **Données du serveur** | `this.state`, ou un store si plusieurs composants s'en servent | `loadData`, qui ajoute chargement / réussite / échec |

## Arborescence

```
framework-js/
├── serve.js                    Petit serveur de développement (exemples et tests)
├── src/
│   ├── framework.js            Point d'entrée : exporte tout le framework
│   ├── core/
│   │   ├── render.js           Afficher une application dans un élément, la retirer
│   │   ├── Component.js        Classe de base : état, minuteries, signal de démontage
│   │   ├── renderQueue.js      Regroupe les rendus demandés par setState
│   │   ├── virtualNode.js      Structure → nœud du DOM virtuel, identité des enfants
│   │   ├── engine.js           Créer, comparer, retirer
│   │   ├── lifecycle.js        Vie d'un composant : rendu, didMount, didUpdate, arrêt
│   │   ├── placeChildren.js    Ranger les enfants dans l'ordre sans les recréer
│   │   ├── elementProps.js     Attributs, événements, champs de formulaire
│   │   ├── safety.js           Refus de ce qui deviendrait du code (XSS)
│   │   └── generateStructure.js  Structure → élément, une seule fois
│   ├── state/
│   │   ├── createStore.js      État partagé
│   │   └── followStore.js      Un composant suit une partie d'un store
│   ├── http/
│   │   ├── HttpClient.js       fetch avec délai, nouvelles tentatives, JSON
│   │   ├── httpErrors.js       Les trois sortes d'échec
│   │   └── loadData.js         Avancement d'une demande dans l'état d'un composant
│   ├── components/
│   │   ├── BrowserRouter.js    Routeur par l'API History, BrowserLink, navigate
│   │   └── HashRouter.js       Routeur par #/chemin, HashLink, navigateHash
│   ├── router/
│   │   ├── startRouter.js      Partie commune : garde, titre, changement de page
│   │   └── matchRoute.js       Adresse → route et paramètres
│   ├── utils/
│   │   ├── typeChecker.js      type_checker version 3
│   │   └── runSafely.js        Une erreur n'empêche pas la suite
│   └── index.html, index.js, routes.js, views/    Exemples
└── tests/                      Voir « Lancer les exemples et les tests »
```

## Les briques

### 1. La structure

```js
{
  tag: "ul",                               // balise, fonction ou classe
  key: "menu",                             // facultatif : identité parmi ses frères
  props: { class: "menu", hidden: false }, // facultatif
  children: [                              // facultatif
    "un texte",
    12,
    isOpen && { tag: "li" },               // false, null et undefined n'affichent rien
    items.map((item) => ({ tag: "li", key: item.id, children: [item.name] })),
  ],
}
```

Propriétés d'une balise :

| Écriture | Effet |
|---|---|
| `onClick: fonction` | gestionnaire d'événement ; `null` ou `false` le retire |
| `dataUserName: "x"` | attribut `data-user-name="x"` |
| `title: "x"`, `class: "a b"` | attribut |
| `disabled: true` | attribut vide (`disabled=""`) ; `false`, `null`, `undefined` : attribut retiré |
| `"aria-hidden": true` | `aria-hidden="true"` (et `false` donne `"false"`) |
| `value`, `checked`, `selected`, `indeterminate` | propriété du champ, donc ce qui est vraiment affiché |
| `ref: (element) => …` | reçoit l'élément une fois dans la page, puis `null` à son retrait |

`ref` n'est appelée qu'à l'arrivée et au retrait, ou quand on l'ajoute ou l'enlève d'un élément gardé. Donner une autre
fonction ne la relance pas : une fonction fléchée est neuve à chaque rendu, et un `ref` qui donne le focus le reprendrait
sans cesse. C'est la dernière fonction donnée qui reçoit `null`.

### 2. Les composants

**Une fonction** reçoit ses propriétés et ses enfants, et retourne une structure :

```js
const Title = ({ level }, children) => ({ tag: `h${level}`, children });

{ tag: Title, props: { level: 2 }, children: ["Bonjour"] }
```

**Une classe** a en plus un état et un cycle de vie :

```js
class Counter extends Component {
  static propTypes = { label: "string", step: { type: "number", optional: true } };

  state = { count: 0 };

  add = () => this.setState((state, props) => ({ count: state.count + (props.step ?? 1) }));

  render() {
    return {
      tag: "button",
      props: { type: "button", onClick: this.add },
      children: [`${this.props.label} : ${this.state.count}`],
    };
  }
}

render(document.getElementById("root"), { tag: Counter, props: { label: "Total" } });
```

- `render(élément, structure)` affiche ; rappelé avec une autre structure, il ne change que les différences.
  `unmount(élément)` retire tout.
- Un composant affiche **une seule** structure, un texte, ou `null`. Ses enfants sont dans `this.props.children`.
- `setState` fusionne à un niveau. Le nouvel état se lit tout de suite dans `this.state` ; l'affichage suit juste après, une
  seule fois pour plusieurs appels. On ne modifie jamais un objet de l'état : on en donne un nouveau (`{ ...data, a: 1 }`),
  sinon `didUpdate` ne peut plus voir ce qui a changé.
- **`this` dans un gestionnaire** : `onClick: this.add` donne la fonction sans son objet. Une méthode ordinaire perdrait
  donc son `this` ; une fonction fléchée déclarée dans la classe, comme `add` ci-dessus, le garde.

### 3. Le cycle de vie

| Moment | Méthode facultative | Ordre avec des enfants |
|---|---|---|
| L'élément est dans la page | `didMount()` | enfants d'abord, puis le parent |
| L'affichage est à jour | `didUpdate(oldProps, oldState)` | enfants d'abord, puis le parent |
| L'élément va disparaître | `willUnmount()` | parent d'abord, puis les enfants |

Enfants d'abord au montage : un parent peut compter sur des enfants prêts. Parent d'abord au démontage : tout est encore en
place quand il s'arrête. `willUnmount` répond toujours à un `didMount` : un composant créé pendant un rendu en échec, donc jamais
affiché, est arrêté sans être appelé. Les `ref` suivent le même ordre, donc un élément est toujours connu dans `didMount`.

Le nettoyage courant est automatique :

```js
didMount() {
  window.addEventListener("online", this.refresh, { signal: this.signal }); // retiré au démontage
  this.every(1000, this.refresh);                // setInterval, arrêté au démontage
  const cancel = this.after(5000, this.hide);    // setTimeout, arrêté au démontage ou par cancel()
}
```

`this.signal` est coupé juste après `willUnmount`. Ensuite, `setState` ne fait plus rien.

### 4. La comparaison

Chaque enfant a une **identité** : sa `key`, ou à défaut sa position dans la liste. Même identité et même `tag` : l'élément
est gardé et mis à jour. Sinon, l'ancien est démonté et un nouveau est créé.

- **Liste dont l'ordre ou le contenu change : donnez une `key` unique** (l'identifiant de la donnée, pas son index). Sans
  clé, retirer le premier élément décale l'état de tous les suivants. `1` et `"1"` sont la même clé.
- Un enfant vide garde sa position : `message && { … }` ne dérange pas le champ qui suit.
- Un tableau placé dans `children` a ses propres positions. Écrivez `[titre, lignes, pied]` plutôt que
  `[titre, ...lignes, pied]` : le pied ne change pas d'identité quand une ligne s'ajoute.
- Déplacer un élément lui ferait perdre le focus : `placeChildren` déplace les autres autour de lui.

### 5. Les événements et les champs

Un seul écouteur est partagé par tous les éléments : il retrouve le gestionnaire actuel. Rien ne s'empile, même si chaque
rendu donne une nouvelle fonction.

Un champ avec `value` suit l'état : il faut aussi `onInput`, sinon le rendu suivant remet l'ancienne valeur.

```js
{ tag: "input", props: { value: this.state.name, onInput: (event) => this.setState({ name: event.target.value }) } }
```

### 6. Les types (`type_checker`)

```js
typeCheck([true, false], { type: "array", properties: ["boolean"] });   // true
assertType(user, { type: "object", properties: { id: "number", role: { enum: ["admin", "reader"] } } }, "user");
// TypeError : user — role : valeur attendue parmi ["admin","reader"].
```

Une conf contient `type`, `value`, `enum`, `properties` (récursif), comme dans le cours. Deux ajouts : `optional: true`, et une
liste de types (`["string", "null"]`). `NaN` est de type `"number"`, comme avec `typeof`. Le framework s'en sert pour :

- `propTypes`, d'une classe ou d'une fonction : vérifiées à la création et à chaque changement, avec le nom du composant et
  le chemin (`Composant Article — tags[1] : type attendu string, reçu number.`) ;
- les données en entrée des constructeurs : `Component`, `HttpClient` (qui refuse aussi un réglage inconnu ou un délai
  impossible), `createStore`, et les routes ;
- l'application peut vérifier ainsi une réponse du serveur avant de l'afficher (voir `views/ArticlePage.js`).

### 7. L'état partagé

```js
const session = createStore({ user: null, theme: "light" });

class Header extends Component {
  constructor(props) {
    super(props);
    followStore(this, session, ({ user }) => ({ userName: user?.name ?? "Invité" }));
  }
  render() {
    return { tag: "p", children: [this.state.userName] };
  }
}

session.setState({ user: { name: "Ada" } }); // Header se redessine ; changer theme ne le toucherait pas
```

`followStore` recopie les valeurs choisies dans l'état du composant et se désabonne au démontage. En dehors d'un composant :
`store.subscribe(fonction)` retourne la fonction de désabonnement.

### 8. Le client HTTP et les états de chargement

```js
const http = new HttpClient({ baseUrl: "/api", timeout: 8000 });

await http.get("/articles/12");                    // contenu JSON déjà lu
await http.post("/articles", { title: "Bonjour" }); // envoyé en JSON
```

| Réglage | Par défaut | Rôle |
|---|---|---|
| `timeout` | 10 000 ms | attente maximale d'une tentative |
| `retries` | 2 | nouvelles tentatives, **seulement pour GET et HEAD** |
| `retryDelay` | 300 ms | pause avant la première, doublée ensuite |
| `headers`, `fetchOptions` | vides | ajoutés à chaque demande |

Une demande est répétée après une coupure, un délai dépassé, ou un statut 502, 503 ou 504. Un envoi (POST, PUT…) ne l'est
jamais sans `{ retries: 1 }` explicite : le serveur a pu traiter le premier avant la coupure.

Échecs, à distinguer avec `instanceof` : `NetworkError`, `TimeoutError`, `ResponseError` (avec `status` et `body`). Une
annulation par `{ signal }` rejette avec une erreur nommée `AbortError`, comme `fetch`. Un corps impossible à écrire en JSON est
une faute du programme : `TypeError`, sans rien envoyer.

`loadData` expose l'avancement au composant. Donnez l'état de départ : le premier `render()` passe avant `didMount`, et lirait
sinon `this.state.article.status` sur `undefined`.

```js
state = { article: { status: LOADING, data: null, error: null } };

didMount() {
  loadData(this, "article", (signal) => http.get("/articles/12", { signal }));
}

render() {
  const { status, data } = this.state.article; // status : LOADING, SUCCESS ou FAILURE
  if (status === LOADING) return { tag: "p", children: ["Chargement…"] };
  if (status === FAILURE) return { tag: "p", props: { role: "alert" }, children: ["Article indisponible."] };
  return { tag: "h1", children: [data.title] };
}
```

Une seconde demande du même nom annule la première, et le démontage annule tout.

### 9. Les routeurs

```js
const router = BrowserRouter(document.getElementById("root"), {
  "/": HomePage,
  "/articles/:id": { page: ArticlePage, title: "Article" },
  "/admin": { page: AdminPage, guard: () => isLogged() || "/login" },
  "*": Page404, // obligatoire
});
```

- La page reçoit `{ path, params }` : `this.props.params.id` vaut `"12"` pour `/articles/12`, toujours en texte.
- `guard` retourne `true`, ou l'adresse où renvoyer. Elle évite d'afficher une page pour rien ; **elle ne protège pas les
  données** : c'est le serveur qui vérifie les droits.
- Une autre adresse est une autre page : l'ancienne est démontée, `willUnmount` compris pour ses enfants.
- Après un changement de page, le focus va au titre `h1`, sauf si la page l'a déjà placé ailleurs.
- `navigate("/articles/12")` change de page depuis le code, même pendant l'affichage d'une page (dans `didMount` par
  exemple) ; `router.stop()` retire les écouteurs et la page.
- Liens : `{ tag: BrowserLink, props: { path: "/" }, children: ["Accueil"] }`, ou l'appel direct
  `BrowserLink({ path: "/", title: "Accueil" })`. Les autres propriétés (`class`, `"aria-current"`…) vont sur la balise `<a>`.

**`HashRouter`** s'utilise de la même façon, avec `HashLink` et `navigateHash`. Ses adresses (`#/articles/12`) ne demandent
aucune configuration du serveur ; celles de `BrowserRouter` demandent qu'il donne la même page HTML partout.

**Pourquoi un événement `pushstate` ?** `history.pushState()` ne prévient personne. `navigate` émet donc cet événement
personnalisé, que le routeur écoute en plus de `popstate` (boutons Précédent et Suivant).

### 10. La sécurité (XSS)

- Un texte devient toujours un nœud texte, jamais du HTML.
- Refusés, avec une erreur : `innerHTML`, `outerHTML`, `srcdoc`, un gestionnaire `on…` donné en texte, une adresse
  `javascript:` (dans `href`, `src`, `action`, `formaction`, `data`, et les valeurs d'une animation SVG : `to`, `from`, `by`,
  `values`), la balise `<script>` (aussi `x:script`, qui en est un dans un SVG).
- Une donnée du serveur peut être un objet qui ressemble à une structure. Vérifiez qu'un texte est un texte (`propTypes` ou
  `assertType`) avant de le mettre dans `children`.

### 11. `generateStructure`

Crée l'élément d'une structure, une seule fois, et laisse l'appelant l'insérer. Pratique pour un affichage qui ne change pas.
Il ne sait pas quand l'élément entre dans la page ni quand il en sort : `ref`, `didMount` et `willUnmount` n'y sont donc jamais
appelés. Pour des composants, utiliser `render`.

## Lancer les exemples et les tests

```bash
node framework-js/tests/runNode.js   # tests sans navigateur (faux DOM, vrai petit serveur HTTP)
node framework-js/serve.js           # puis http://localhost:8140/ et /framework-js/tests/index.html
```

| Dossier | Contenu |
|---|---|
| `tests/cases/` | communs à Node et au navigateur : types, structure, comparaison, composants, erreurs et reprise, store, liens, routes |
| `tests/node/` | client HTTP |
| `tests/browser/` | focus, curseur, défilement, SVG, `<dialog>`, événements, historique |

Les tests « au hasard » comparent à chaque fois la page mise à jour avec un affichage neuf de la même structure, une fois sans
panne et une fois après des rendus en échec.

## Limites

- **Un composant affiche une seule structure** : pas de fragment, il faut une balise autour d'une liste.
- **Pas de message de remplacement en cas d'erreur** : un composant dont le rendu échoue garde son ancien affichage (ou
  n'apparaît pas, s'il est nouveau), ses voisins sont mis à jour, et un rendu correct répare tout. Après un `setState`,
  l'erreur va dans la console ; `render(élément, …)` la lève, et l'application peut l'attraper pour afficher un message. S'il
  y a plusieurs erreurs, seule la première est signalée. Une minuterie lancée par un constructeur qui échoue ensuite
  lui-même n'est pas arrêtée : lancez-les dans `didMount`.
- **Le DOM appartient au framework** : une classe ajoutée à la main est effacée quand la propriété `class` change ; un
  enfant ajouté à la main dans une balise gérée passe à la fin. Les attributs jamais cités dans `props` ne sont pas touchés.
- **Changer de parent recrée l'élément** : une `key` n'est comparée qu'entre frères.
- **Pas d'accès direct à un composant enfant** : un parent lui parle par ses propriétés. `ref` ne donne que des éléments.
- `class` et `for` s'écrivent comme en HTML (pas `className`), et `style` est un texte. `spellcheck`, `contenteditable` et
  `draggable` veulent `"false"` en texte.
- **Des pages qui se renvoient sans fin dès l'ouverture** : l'erreur est levée avant que `BrowserRouter` ou `HashRouter` ait
  rendu le routeur, donc sans `router.stop()` possible ; appelez `unmount(élément)` dans le `catch` pour vider l'écran.
- `setState` redessine même si la valeur n'a pas changé ; `followStore`, lui, compare avant.
- `HttpClient` envoie du JSON, pas de fichiers. Les gardes ne peuvent pas attendre une réponse du serveur.
- Une page commune (en-tête, menu) est recréée à chaque changement d'adresse, car chaque route affiche toute la page.

## Les demandes et où elles sont faites

| Demande | Où |
|---|---|
| `tag` peut être une fonction ou une classe | `core/engine.js`, `buildComponent` |
| Classe `Component`, propriétés et état | `core/Component.js` |
| L'instance reste en mémoire et sert au rendu suivant | `node.instance`, gardé par `updateNode` (`core/engine.js`) |
| Des composants dans les routes et dans d'autres composants | `router/startRouter.js` ; rendu récursif du moteur |
| `setState` fusionne puis redessine | `core/Component.js`, `core/renderQueue.js` |
| Où retrouver le DOM du composant | `domOf` (`core/engine.js`) |
| Version avancée : comparaison, focus et curseur gardés | `core/engine.js`, `core/placeChildren.js` |
| `this` dans les gestionnaires | fonctions fléchées, voir « Les composants » et `views/Page1Class.js` |
| Plusieurs `setState` d'affilée | un seul rendu : `core/renderQueue.js` |
| `value`, `checked`… | `updateFieldProperties` (`core/elementProps.js`) |
| `didMount`, `didUpdate`, `willUnmount`, facultatifs et ordonnés | `core/lifecycle.js` ; ordre vérifié dans `tests/cases/component.test.js` |
| Boucle infinie dans `didUpdate` | arrêtée avec un message : `core/renderQueue.js` |
| Nettoyage des écouteurs et des minuteries | `this.signal`, `after`, `every` (`core/Component.js`) |
| Le routeur démonte la page quittée, enfants compris | `router/startRouter.js` |
| `Page1Class` exécutable | `views/Page1Class.js`, à l'adresse `/page1-class` de l'exemple |

La note d'origine du professeur suit, sans changement.

---

## Note pour les étudiants : ce qu'il reste à construire

`views/Page1Class.js` n'est **pas** du code qui marche : c'est un **aperçu de l'API cible**. Votre travail consiste à écrire le framework qui le rend exécutable. Trois chantiers, dans cet ordre.

### 1. Gestion des composants

Aujourd'hui, `generateStructure` ne sait rendre que des balises HTML (`tag` est une chaîne). Il faut qu'il comprenne deux nouveaux types de `tag` :

- **Une fonction** (composant fonctionnel, ex. `BrowserLink`) : le moteur l'appelle avec ses `props` (et ses `children`), et rend la structure qu'elle retourne.
- **Une classe héritant de `Component`** (ex. `Page1Class`) : le moteur crée une **instance** avec ses `props`, appelle sa méthode `render()`, et rend la structure retournée.

À prévoir :
- une classe de base `Component` (stockage de `props` et de `state`) ;
- le moteur doit **distinguer** chaîne / fonction / classe ;
- l'instance doit **rester en mémoire** tant que le composant est affiché : elle porte l'état et sera réutilisée au re-rendu ;
- les routes pourront alors contenir des composants, pas seulement des fonctions de vue ;
- un composant peut en contenir d'autres : le rendu est récursif, comme pour les balises.

### 2. Re-rendu automatique à partir d'un changement de state

Dans `Page1Class`, `setState` est appelé pour changer l'affichage, sans jamais toucher au DOM à la main (contrairement à `Page1Struct`). C'est au framework de faire le lien entre « l'état a changé » et « l'écran est à jour ».

Principe attendu :
1. `setState(partiel)` **fusionne** le nouvel état avec l'ancien ;
2. il **déclenche un nouveau rendu** du composant : appel de `render()` pour obtenir une nouvelle structure ;
3. le DOM affiché est **mis à jour** pour refléter cette structure.

Points de réflexion :
- **Où retrouver le DOM du composant ?** Il faut garder une référence à l'élément racine qu'il a produit.
- **Version simple** : reconstruire tout le DOM du composant et remplacer l'ancien (`replaceChild`). Ça marche, mais perd le focus d'un `<input>`, la position du curseur, etc. : à constater et à discuter.
- **Version avancée** (bonus) : comparer l'ancienne et la nouvelle structure (diff) et ne modifier que ce qui a changé.
- **`this` dans les gestionnaires** : `onBlur: this.inputIntoText` perd son `this` ; comprendre pourquoi et comment le framework ou l'auteur du composant doit le gérer.
- **Plusieurs `setState` d'affilée** : faut-il re-rendre à chaque appel ou les regrouper ? (réflexion, pas obligatoire)
- Les props de type `value`, `checked`… ne se comportent pas comme de simples attributs : à tester avec l'`<input>` de `Page1Class`.

### 3. Cycle de vie d'un composant

Un composant a une **vie** : il apparaît, il évolue, il disparaît. Le framework doit offrir des **points d'accroche** (méthodes optionnelles que l'auteur du composant peut définir) appelés automatiquement à ces moments clés. *Aucun code ici : uniquement les concepts.*

**`didMount` : le composant vient d'apparaître**
- Appelé **une seule fois**, juste après la première insertion de son DOM dans la page.
- À ce moment, ses éléments existent réellement : on peut les mesurer, leur donner le focus.
- C'est l'endroit prévu pour les effets de bord de démarrage : charger des données depuis une API, lire le stockage local, démarrer un minuteur, s'abonner à un événement global.
- Piège à comprendre : si on y change le state, cela provoque un nouveau rendu juste après le premier.

**`didUpdate` : le composant vient d'être mis à jour**
- Appelé **après chaque re-rendu** (jamais pour le tout premier rendu), quand le DOM reflète déjà le nouvel état.
- Utile pour réagir à un changement : resynchroniser quelque chose avec le DOM, déclencher une action si une valeur précise a changé, sauvegarder.
- Il est donc utile de pouvoir comparer **l'ancien et le nouvel état** (et les anciennes props) pour savoir *ce qui* a changé.
- Piège majeur : changer le state sans condition dans `didUpdate` provoque un re-rendu, qui rappelle `didUpdate`, etc. : **boucle infinie**. Il faut toujours conditionner.

**`willUnmount` : le composant va disparaître**
- Appelé **une seule fois, juste avant** le retrait de son DOM de la page (changement de route, parent qui ne l'affiche plus).
- Rôle : **nettoyer** ce que `didMount` (ou le composant) a mis en place : minuteurs, écouteurs d'événements globaux (`window`, `document`), requêtes en cours, abonnements.
- Sans ce nettoyage : fuites mémoire, et code qui continue à s'exécuter pour un composant qui n'existe plus (par exemple, un écouteur qui modifie le state d'un composant démonté).

**Ordre et déclenchement à faire respecter par le framework**
- Cycle complet d'un composant : *construction → premier rendu → insertion dans le DOM → `didMount` → (changements de state → re-rendu → `didUpdate`)* répété autant de fois que nécessaire *→ `willUnmount` → retrait du DOM*.
- Le **routeur** est le premier endroit où un composant disparaît : le changement de page doit déclencher `willUnmount` sur la page quittée, y compris sur ses composants enfants.
- Ces méthodes sont **optionnelles** : le framework doit vérifier qu'elles existent avant de les appeler.
- Les composants **fonctionnels** n'ont pas d'instance : ils n'ont donc pas de cycle de vie dans cette version du framework.

### Ordre de travail conseillé

1. Rendre `Component` + `tag` fonction/classe dans `generateStructure`, afficher `Page1Class` sans état dynamique.
2. Implémenter `setState` avec re-rendu complet, vérifier que `Page1Class` est éditable.
3. Ajouter `didMount`, puis `willUnmount` (branché sur le routeur), puis `didUpdate`.
4. Bonus : diff entre structures pour éviter de tout reconstruire.
