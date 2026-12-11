# Architecture du mini-framework

Un mini-framework front « à la React » écrit en JavaScript natif (modules ES, sans build, sans dépendance). Il repose sur deux idées :

1. **Une vue est une fonction qui retourne une structure** (un objet JS décrivant le DOM), pas du DOM directement.
2. **Un moteur (`generateStructure`) transforme cette structure en vrais éléments DOM**, et un **routeur** décide quelle vue afficher selon l'URL.

## Arborescence

```
web_api/
├── index.html                  # Page unique, contient <div id="root"> et charge index.js
├── index.js                    # Point d'entrée : monte le routeur dans #root
├── routes.js                   # Table de routage : chemin -> fonction de vue
├── core/
│   └── generateStructure.js    # Moteur : structure (objet) -> élément DOM
├── components/
│   ├── BrowserRouter.js        # Routeur basé sur l'History API (+ composant BrowserLink)
│   └── HashRouter.js           # Routeur basé sur le hash (#/chemin)
└── views/
    ├── Page1Struct.js          # Vue fonctionnelle : tableau 5x5 éditable (localStorage)
    ├── Page404Struct.js        # Vue fonctionnelle : page 404 avec lien
    └── Page1Class.js           # Brouillon : version « classe avec state » (non fonctionnelle)
```

## Flux d'exécution

```
index.html
   └─ <script type="module" src="index.js">
         └─ BrowserRouter(#root, routes)
               ├─ lit window.location.pathname
               ├─ routes[path] ?? routes["*"]   -> fonction de vue
               ├─ vue()                          -> structure {tag, props, children}
               ├─ generateStructure(structure)   -> élément DOM
               └─ #root.appendChild(élément)

Navigation (clic sur un BrowserLink, ou bouton précédent/suivant)
   └─ événement "pushstate" / "popstate"
         └─ même chaîne, mais on remplace l'ancien enfant de #root (replaceChild)
```

## Les briques

### 1. La structure (le « format » du framework)

Une structure est un objet simple :

| Clé        | Type                         | Rôle                                         |
|------------|------------------------------|----------------------------------------------|
| `tag`      | `string`                     | Nom de la balise HTML (`"div"`, `"table"`…)  |
| `props`    | `object` (optionnel)         | Attributs et gestionnaires d'événements      |
| `children` | `array` (optionnel)          | Enfants : `string` (texte) ou autre structure |

```js
{
  tag: "div",
  props: { id: "foo" },
  children: [
    { tag: "p", children: [{ tag: "input", props: { type: "color" } }] },
    "Coucou",
  ],
}
```

### 2. `core/generateStructure.js` : le moteur de rendu

Fonction **récursive** qui construit le DOM :

1. `document.createElement(structure.tag)`
2. Pour chaque entrée de `props`, selon le **nom** de la prop :

   | Forme du nom        | Traitement                                                   | Exemple                                  |
   |---------------------|--------------------------------------------------------------|------------------------------------------|
   | `on` + Majuscule    | `addEventListener(nom sans "on", en minuscules, fonction)`   | `onClick` → événement `click`            |
   | `data` + Majuscule  | `elem.dataset[nom sans "data", en minuscules] = valeur`      | `dataCoord` → `data-coord`               |
   | autre               | `setAttribute(nom, valeur)`                                  | `id`, `type`, `href`, `value`…           |

3. Pour chaque enfant : une `string` devient un nœud texte (`createTextNode`), un objet est rendu récursivement.
4. Retourne l'élément (non encore inséré dans la page).

### 3. Les vues

Une vue est une **fonction sans argument qui retourne une structure**. Elle peut contenir sa propre logique (lecture du `localStorage`, gestionnaires d'événements en closure…).

`views/Page404Struct.js` : la plus simple.

```js
import { BrowserLink } from "../components/BrowserRouter.js";

export default function Page404() {
  return {
    tag: "h1",
    children: [
      BrowserLink({ title: "Page 1", path: "/page1" }), // appel direct, retourne une structure <a>
      { tag: "br" },
      { tag: "i", children: ["Page 404"] },
    ],
  };
}
```

`views/Page1Struct.js` : un tableau 5×5 dont chaque cellule devient un `<input>` au clic, et sauvegarde sa valeur dans `localStorage` (clé `"karl"`) au `blur`. Les coordonnées passent par `dataCoord` → `td.dataset.coord`. Ici la mise à jour de l'UI après édition se fait **à la main** avec l'API DOM (le framework ne re-rend pas tout seul).

### 4. `routes.js` : la table de routage

Simple objet `chemin -> vue`. La clé spéciale `"*"` est la route par défaut (404).

```js
import Page1Struct from "./views/Page1Struct.js";
import Page404 from "./views/Page404Struct.js";

export default {
  "/page1": Page1Struct,
  "*": Page404,
};
```

### 5. `components/BrowserRouter.js` : routeur History API

```js
BrowserRouter(rootElement, routes)
```

- `managePath()` : lit `window.location.pathname`, choisit la vue (`routes[path] ?? routes["*"]`) et l'exécute.
- Rendu initial : `rootElement.appendChild(generateStructure(managePath()))`.
- Écoute **`popstate`** (boutons précédent/suivant du navigateur) et **`pushstate`** (événement personnalisé, voir ci-dessous) pour remplacer le contenu : `rootElement.replaceChild(nouveau, rootElement.childNodes[0])`.

**Pourquoi un événement `pushstate` personnalisé ?** `history.pushState()` ne déclenche aucun événement. `BrowserLink` appelle donc `pushState` puis `window.dispatchEvent(new Event("pushstate"))` pour que le routeur se mette à jour. (Le code commenté en haut du fichier montrait l'alternative : surcharger `history.pushState`.)

**`BrowserLink(props)`** : un composant « lien interne » qui retourne une structure `<a>` :

```js
BrowserLink({ title: "Page 1", path: "/page1" })
// => { tag: "a", props: { href: "/page1", onClick: ... }, children: ["Page 1"] }
```

Au clic : `preventDefault()` (pas de rechargement), `pushState`, puis événement `pushstate`.

### 6. `components/HashRouter.js` : routeur par hash

Même principe, mais basé sur `window.location.hash` (`#/page1`) et l'événement `hashchange`. Avantage : fonctionne sans configuration serveur (pas de réécriture d'URL).

**`HashLink(props)`** : l'équivalent de `BrowserLink` pour ce routeur. Il retourne une structure `<a href="#/chemin">`. Aucun `onClick` n'est nécessaire : le navigateur met à jour le hash tout seul et émet `hashchange`, que le routeur écoute.

```js
HashLink({ title: "Page 1", path: "/page1" })
// => { tag: "a", props: { href: "#/page1" }, children: ["Page 1"] }
```

> `BrowserLink` et `HashLink` ne sont pas interchangeables : chacun doit être utilisé avec son routeur (`BrowserLink` sous `HashRouter` ne déclenche aucune navigation).

## Exemples d'utilisation

### Démarrer l'application

Le routeur utilise `pathname` : il faut un serveur qui renvoie `index.html` pour **toutes** les URL (sinon `/page1` donne une 404 serveur).

```bash
cd web_api
npx serve -s .          # -s = mode SPA, fallback sur index.html
# puis ouvrir http://localhost:3000/page1
```

### Créer une nouvelle vue

```js
// views/Hello.js
export default function Hello() {
  return {
    tag: "div",
    props: { id: "hello" },
    children: [
      { tag: "h1", children: ["Bonjour"] },
      { tag: "p", children: ["Ceci est ma page."] },
    ],
  };
}
```

### L'enregistrer comme route

```js
// routes.js
import Hello from "./views/Hello.js";

export default {
  "/page1": Page1Struct,
  "/hello": Hello,
  "*": Page404,
};
```

### Gérer un événement

Préfixe `on` + nom de l'événement avec une majuscule :

```js
{
  tag: "button",
  props: {
    onClick: () => alert("Clic !"),
    onMouseOver: () => console.log("survol"),
  },
  children: ["Cliquez-moi"],
}
```

### Ajouter un lien de navigation

```js
import { BrowserLink } from "../components/BrowserRouter.js";

children: [
  BrowserLink({ title: "Aller à Hello", path: "/hello" }),
]
```

### Boucler pour générer des enfants

Comme une structure n'est qu'un objet, on utilise `Array.from` / `map` (cf. `Page1Struct`) :

```js
{
  tag: "ul",
  children: ["pomme", "poire", "kiwi"].map((fruit) => ({
    tag: "li",
    children: [fruit],
  })),
}
```

### Utiliser le HashRouter à la place

```js
// index.js
import HashRouter from "./components/HashRouter.js";
import routes from "./routes.js";

HashRouter(document.getElementById("root"), routes);
// URLs : index.html#/page1
```

Dans les vues, remplacer `BrowserLink` par `HashLink` :

```js
import { HashLink } from "../components/HashRouter.js";

children: [
  HashLink({ title: "Aller à Hello", path: "/hello" }),
]
```

## Limites et points d'attention (état actuel)

- **Pas de re-rendu automatique** : aucun `state`, pas de diff. Pour changer l'affichage, soit on manipule le DOM à la main (comme `Page1Struct`), soit on remplace toute la page via le routeur.
- **`views/Page1Class.js` est un brouillon non exécutable** : il étend une classe `Component` inexistante, utilise `setState`, `storage`, `MAX_TR`/`MAX_TD`, `MiniReact` non définis, un import sans extension `.js`, et un `constructor` sans `super(props)`. Il illustre la direction envisagée (composants à état, cf. le commentaire `MiniReactDOM.render` dans `index.js`).
- **`tag` ne peut pas être une fonction** : `Page1Class` utilise `tag: BrowserLink`, ce que `generateStructure` ne gère pas (il attend une chaîne). Aujourd'hui, un composant s'appelle directement : `BrowserLink({...})`.
- **Props limitées** : tout ce qui n'est pas `on*`/`data*` passe par `setAttribute`. Donc `className` ne marche pas (utiliser `class`), `value` ne fixe que la valeur initiale, et une prop à `null`/`undefined` est écrite en texte (`"null"`) ; un `onClick: null` fera échouer `addEventListener` silencieusement côté navigateur (ignoré), mais reste à éviter.
- **`dataset` en minuscules** : `dataUserId` produit `data-userid` (et non `data-user-id`).
- **Un seul enfant remplaçable** : les routeurs font `replaceChild(..., rootElement.childNodes[0])`, ce qui suppose que `#root` ne contient qu'un seul nœud (pas d'espaces/commentaires ajoutés dedans).
- **Pas de paramètres de route** : la correspondance est exacte (`"/user/42"` ne matche pas `"/user/:id"`).
- **`Page404Struct.js` utilise `BrowserLink`** : avec `HashRouter`, son lien ne navigue pas. Il faut le remplacer par `HashLink` (ou choisir le lien selon le routeur).
- **Ouverture directe du fichier (`file://`)** : `pathname` vaut alors le chemin du fichier → toujours la route `"*"`. Utiliser un serveur, ou le `HashRouter`.

## Pistes d'évolution

1. Accepter les fonctions comme `tag` dans `generateStructure` (`tag: BrowserLink` → `tag(props, children)`), pour de vrais composants.
2. Ajouter une classe `Component` avec `state` / `setState` qui re-déclenche `render()` puis remplace le DOM.
3. Introduire une fonction `render(rootElement, structure)` (le `MiniReactDOM.render` esquissé dans `index.js`).
4. Paramètres de route (`/user/:id`) et nettoyage des écouteurs au changement de page.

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
