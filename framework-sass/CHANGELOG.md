# Changelog — framework-sass

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versions : [SemVer](https://semver.org/lang/fr/) · Tags : `sass-vX.Y.Z`

## [Non publié]

Point de départ : le framework SASS du cours (TP2), repris tel quel dans le commit
« reprend le framework SASS du cours (version d'origine) ».

### Ajouté
- Configuration par l'application : `@use "…/framework-sass/src/main" with (...)` accepte
  `$colors`, `$on-colors`, `$font-body`, `$font-heading` et `$breakpoints`. Les couleurs
  passées complètent ou remplacent celles par défaut.
- Une couleur peut être une map `(light: …, dark: …)`, quel que soit son nom (avant :
  seulement `text` et `surface`).
- Thème forcé avec l'attribut `data-theme="light"` ou `data-theme="dark"`, sur la page
  entière ou sur une seule zone.
- Variable `--heading-font` pour les titres `h1` à `h3`.
- Les abstracts (`rem()`, mixins de titres) sont accessibles depuis le point d'entrée.
- Tailles de bouton `.button--sm` et `.button--lg` (déjà utilisées par le guide de style).
- État désactivé des boutons (`:disabled` et `[aria-disabled="true"]`) : apparence
  atténuée, curseur « interdit », pas d'effet de survol.
- Contour de focus visible (`:focus-visible`) sur tous les éléments, de la couleur du
  texte, décalé de 2 px (RGAA AA : contraste d'au moins 3:1 en thème clair et sombre).
- Prise en compte de `prefers-reduced-motion: reduce` : une seule règle générique coupe
  les transitions et arrête les animations (dont l'indicateur de chargement).
- Utilitaire `.visually-hidden` (texte lu par les lecteurs d'écran mais invisible),
  dans le nouveau dossier `src/utilities/`.
- Configuration `$font-mono` et variable `--mono-font` (police à chasse fixe).
- Variante `--nom-strong` pour chaque couleur qui a une couleur de texte associée :
  foncée si le texte est clair, éclaircie s'il est foncé (le contraste augmente toujours).
- Variable `--leading-heading` : interligne des titres `h1` à `h3` (1.5, comme avant).
- Partiel `base/forms.scss` : bordure des champs de saisie et couleur du texte d'exemple.

### Modifié
- `$agnostic` et `$on-colors` deviennent `$palette` et `$on-palette` (résultat de la
  fusion entre les valeurs par défaut et la configuration).
- Les boutons ne génèrent un modificateur de couleur que si cette couleur a une couleur
  de texte associée dans `$on-palette`.
- Les variantes `-muted` sont écrites en oklch (plus de valeurs hors gamut).
- `primary` a une valeur par thème : `#0d6efd` en clair (inchangé), `#6ea8fe` en sombre
  (7,8:1 sur la surface sombre au lieu de 4,2:1). `on-primary` devient `#111` en sombre.
- Les liens sont soulignés par défaut (`text-underline-offset: 0.15em`) ; `.button` et
  `.menu__item` ne le sont pas. Au survol, la couleur d'un lien se rapproche de celle du
  texte (plus contrastée) au lieu de s'éclaircir.
- Survol des boutons colorés : fond `--nom-strong` au lieu de `--nom-muted`, couleur de
  texte `--on-nom` conservée.
- Le reset ne fixe plus `font-size`, `font-weight` ni `font-style` : les valeurs du
  navigateur s'appliquent (titres, `strong`, `b` et `th` en gras, `em`, `i`, `cite` et
  `address` en italique, `small`, `sub` et `sup` réduits) et un élément placé dans un
  titre hérite de sa taille. `.button` fixe sa taille à `1rem`, `h4` à `h6` restent à
  `1rem`, les champs et boutons de formulaire héritent la taille de leur parent.
- Les listes `ul` et `ol` sans classe retrouvent puces, numéros et retrait ; une liste
  avec une classe (`.menu`) reste sans puce.

### Supprimé
- Le chargement de la police Inter depuis Google Fonts (RGPD : aucun appel à un service
  externe). La police par défaut devient `system-ui`.
- Les variables `--light-grey` et `--text-color`, fixes et illisibles en thème sombre :
  le menu utilise maintenant `--text` et `--surface`.

### Corrigé
- Le reset effaçait des repères : gras et italique des éléments de texte, police à chasse
  fixe de `code`/`kbd`/`samp`/`pre`, `dt` en gras, `del`/`s` barrés, `ins`/`u` soulignés,
  `abbr[title]` souligné en pointillés, surlignage de `mark`, trait de `hr`, triangle de
  `summary`, bordure des champs de saisie. Ils sont rétablis.
- Survol des boutons colorés illisible : le survol générique imposait `--surface-muted`
  au texte (1,5:1 sur `warning`) et le fond `-muted` éclairci descendait à 3,4:1. Au
  survol, toutes les couleurs par défaut dépassent maintenant 7:1, en clair et en sombre.
- Texte d'exemple des champs (`::placeholder`) atténué mais lisible (au moins 4,5:1).
- `letter-spacing: 2%` (valeur non reconnue par les navigateurs) devient `0.02em`.
- Les boutons n'animent plus que la couleur et le fond (au lieu de `transition: all`).
- Les éléments de menu fonctionnent sur un `<a>` ou un `<button>` (bloc pleine largeur,
  texte aligné à gauche) et ont au focus clavier le même rendu qu'au survol, variantes
  de couleur comprises.
- Le survol des liens (`a`) ne change plus la couleur du texte d'un composant posé sur un
  lien (`.button`, `.menu__item`).
- `line-height` de `body` défini une seule fois : le mixin `current` utilise `--leading`.
- Alias des abstracts harmonisé (`ab`) dans `layout/container.scss` ; retour à la ligne
  final dans tous les fichiers.
- `design-guide.html` : page en français (`lang="fr"`, titre, textes), liens `href="#"`
  corrigés, rangées `success` et `warning` à la place des doublons `danger`, bouton
  désactivé, indicateurs de chargement annoncés (`role="status"`), menus utilisables
  au clavier, contenu dans `<main>`, noms de boutons distincts et parlants.
- `base.html` : page en français ; l'image venait d'un service externe (picsum.photos),
  elle est remplacée par un SVG intégré avec un nom accessible ; `<progress>` et `<meter>`
  ont un `<label>`.
