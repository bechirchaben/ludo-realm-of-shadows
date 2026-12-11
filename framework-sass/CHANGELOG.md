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

### Modifié
- `$agnostic` et `$on-colors` deviennent `$palette` et `$on-palette` (résultat de la
  fusion entre les valeurs par défaut et la configuration).
- Les boutons ne génèrent un modificateur de couleur que si cette couleur a une couleur
  de texte associée dans `$on-palette`.
- Les variantes `-muted` sont écrites en oklch (plus de valeurs hors gamut).

### Supprimé
- Le chargement de la police Inter depuis Google Fonts (RGPD : aucun appel à un service
  externe). La police par défaut devient `system-ui`.
- Les variables `--light-grey` et `--text-color`, fixes et illisibles en thème sombre :
  le menu utilise maintenant `--text` et `--surface`.
