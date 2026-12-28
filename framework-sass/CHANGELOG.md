# Changelog — framework-sass

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · Versions : [SemVer](https://semver.org/lang/fr/) · Tags : `sass-vX.Y.Z`

## [Non publié]

Point de départ : le framework SASS du cours (TP2), repris tel quel dans le commit
« reprend le framework SASS du cours (version d'origine) ».

Le 28/12/2026 (branche `feat/framework-sass-amelioration`) : framework complété (réglages,
mixins, grille, composants, utilitaires, guide de style). Ces lignes sont en tête de chaque
partie ci-dessous, marquées « (28/12) ». Compatible avec les configurations existantes : les
réglages, classes, mixins et variables CSS d'avant gardent leur nom et leur effet.

### Ajouté
- (28/12) **Réglages communs** (`src/abstracts/_settings.scss`), tous changeables par
  `@use … with (…)` : échelle d'espacements `$spaces` (clés 0 à 7, de 0 à 3rem),
  fond de survol (`$hover-background`), opacité d'un élément désactivé
  (`$disabled-opacity`),
  arrondis (`$radius-md`, `$radius-pill`), épaisseurs de bord (`$border-thin`,
  `-medium`, `-thick`), ombres (`$shadow-md`, `$shadow-lg`, `$shadow-color`), durées
  (`$duration-fast`, `$duration-slow`), plans d'empilement (`$z-layers`, plan `"toast"`), taille mini des
  cibles (`$target-min-size` : 24 px) et des champs (`$control-min-height` : 44 px), focus
  (`$focus-color`, `$focus-width`, `$focus-offset`, `$focus-halo`), grille
  (`$grid-columns`, `$grid-gap`, `$grid-auto-min`), barre latérale (`$sidebar-width`,
  `$sidebar-content-min`), fenêtre (`$dialog-width`, `$dialog-wide-width`,
  `$backdrop-opacity`), bord d'un champ en erreur (`$invalid-color`). Typographie :
  `$line-height`, `$line-height-heading`, `$line-height-tight`, `$line-height-compact`,
  `$font-size-small`. Comme `$colors`, les maps `$spaces` et `$z-layers` passées en
  configuration complètent celles par défaut (`map.merge`) : une application ajoute ou
  remplace des clés sans perdre les autres. Les mesures propres à un seul composant sont
  nommées en haut de son fichier.
- (28/12) **Fonctions** : `space(4)` (espacement de l'échelle), `z("toast")` (plan
  d'empilement), `breakpoint("md")` (largeur d'un point de rupture). Un nom inconnu arrête
  la compilation avec un message qui donne les noms possibles.
- (28/12) **Mixins généraux** (`src/abstracts/_mixins.scss`) : `from()` et `until()` (à
  partir de / sous une taille d'écran), `focus-ring()` (contour de focus, avec liseré
  possible), `hover-when-enabled` (survol des éléments actifs seulement), `disabled-state`
  (apparence d'un élément désactivé), `motion-safe` et `motion-reduce` (préférence « moins
  d'animations »), `visually-hidden()`, `truncate()` (une ligne coupée par « … »),
  `stack()`, `cluster()`, `auto-grid()`.
- (28/12) Mixins `short-screen($max-height)` (écrans d'au plus cette hauteur, la limite
  comprise ; se combine avec `from()`) et `forced-colors` (mode de contraste élevé de
  Windows), ajoutés quand une application en a eu besoin.
- (28/12) **Mixins de composants** (`src/abstracts/_component-mixins.scss`), pour une
  application qui garde ses propres classes : `panel()`, `dialog()`, `control` (champ de
  saisie), `button-outline()`, `component-title`, `dialog-width()` (largeur d'une fenêtre).
- (28/12) **Mise en page** : grille de 12 colonnes `.grid` avec `.grid__item--6` et
  `.grid__item--md-6` (une taille d'écran), grille automatique `.grid--auto` (variable
  `--grid-min`), pile `.stack`, ligne `.cluster` (`--center`, `--end`, `--between`),
  barre latérale `.sidebar-layout` (`__side`, `__main`), sans point de rupture.
- (28/12) **Composants** (un fichier chacun, BEM) : panneau `.panel` (`__header`,
  `__title`, `__footer`, `--accent`, `--compact`) ; champ `.form-field` (`__label`,
  `__input`, `__help`, `__error`, état `aria-invalid="true"`) ; fenêtre modale `.dialog`
  sur `<dialog>` (`__title`, `__text`, `__actions`, `--wide`, `--accent`) ; alerte
  `.alert` (`--success`, `--warning`, `--danger`, symbole en plus de la couleur) et pile de
  notifications `.alert-stack` ; badge `.badge` ; avatar `.avatar` (`__image`, `--sm`,
  `--lg`, couleurs) ; onglets `.tabs` (`__list`, `__tab`, `__panel`, suivent
  `aria-selected`) ; liste de choix `.option-list` (`__option`, `aria-pressed`, `--row`).
- (28/12) **Boutons** : `.button--outline` (contour), `.button--ghost` (discret),
  `.button--block` (toute la largeur). Variable `--button-border` : un bouton à contour garde
  la même taille qu'un bouton plein, dans toutes les tailles.
  En mode de contraste élevé de Windows (`forced-colors`), un bouton plein ou discret reçoit
  un bord fin `ButtonText` pour rester visible, sans changer de taille.
- (28/12) **Utilitaires** : espacements `.mt-*`, `.mb-*`, `.p-*`, `.gap-*` (0 à 7) et
  `.mx-auto` ; texte `.text-start`, `.text-center`, `.text-end`, `.text-small`,
  `.text-secondary`, `.truncate` ; affichage `.d-none`, `.d-block`, `.d-inline-block`,
  `.d-flex`, `.d-grid` et leur version par taille d'écran (`.d-md-none`…). Tous en
  `!important` (`.truncate` et `.visually-hidden` compris, par le paramètre `$important`
  de leur mixin) et chargés en dernier.
- (28/12) Couleurs par défaut `text-secondary` (texte moins important, au moins 4,5:1) et
  `border` (bord décoratif) : variables `--text-secondary` et `--border`.
- (28/12) Règle `[hidden] { display: none !important; }` dans le reset.
- (28/12) `pre` défile dans sa largeur (`overflow-x: auto`) au lieu d'élargir la page.
- (28/12) Dossier `src/themes/` (`_color-scheme.scss`) : les règles `data-theme` y sont
  rangées (architecture 7-1).
- (28/12) Guide de style `design-guide.html` refait : chaque composant, la grille, les mises
  en page et les utilitaires, montrés en thème clair et en thème sombre côte à côte, avec leur
  code HTML ; sommaire ; un petit script local seulement pour les onglets, la liste de choix
  et l'ouverture de la fenêtre dans un navigateur sans `commandfor`. Une dernière section,
  « Outils Sass », donne le code des mixins à utiliser sur ses propres classes (tailles
  d'écran, préférences de l'utilisateur, composants).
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
- (28/12) Tous les partiels prennent un tiret bas (`_button.scss`…), y compris les fichiers
  d'index ; `abstracts/variables.scss` devient `abstracts/_colors.scss`, les points de
  rupture passent dans `abstracts/_settings.scss`. Ordre de chargement : abstracts, base,
  themes, layout, components, utilities.
- (28/12) `.button` : `box-sizing: border-box`, hauteur mini de 24 px, coins arrondis
  (`$radius-md`), texte en gras et centré ; remplissage écrit avec `--button-border` (même
  valeur calculée qu'avant).
- (28/12) `.menu`, `.spinner` et `.container` utilisent les réglages : mêmes valeurs,
  sauf l'arrondi d'un élément de menu (0,375rem → `$radius-md`, 0,5rem) et sa hauteur
  minimale (`min-height` : `$target-min-size`, 24 px). `.container`
  écrit ses marges en propriétés logiques (`padding-inline`, `margin-inline`) et ses media
  queries en syntaxe d'intervalle (`width >= 576px`).
- (28/12) `.spinner` n'a plus de modificateur pour les couleurs `border` et `white`
  (moins de 3:1 avec la surface pour un élément graphique).
- (28/12) Le contour de focus de base et la règle « moins d'animations » passent par les
  mixins `focus-ring` et `motion-reduce` (même CSS produit qu'avant).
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
- (28/12) `primary` en thème clair : `#0b5ed7` (5,8:1 sur le blanc) au lieu de `#0d6efd`
  (4,50:1 pile).
- (28/12) Sélecteur des champs de `base/_forms.scss` écrit sur plusieurs lignes (liste
  `$-not-text-inputs`) au lieu d'une seule longue ligne ; même CSS produit.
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
