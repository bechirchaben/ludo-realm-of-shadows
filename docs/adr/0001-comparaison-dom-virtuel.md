# ADR 0001 — Comparaison du DOM virtuel dans le framework JS

- **Statut** : proposé le 14/12/2026, à valider par @OTCHO00 (responsable de `framework-js/`)
- **Où c'est fait** : `framework-js/src/core/` (`virtualNode.js`, `engine.js`, `lifecycle.js`, `placeChildren.js`)

## Contexte

Quand une donnée change, l'écran doit suivre sans être entièrement reconstruit : reconstruire ferait perdre le champ en
cours de saisie, le focus du clavier et les animations, et le sujet l'interdit. Le framework garde donc en mémoire une
description légère de l'écran (le DOM virtuel), la compare à la nouvelle et ne retouche que les différences.

## Décision

1. **On compare niveau par niveau**, jamais un élément avec un autre d'une autre branche.
2. **Type différent = on remplace.** Un `div` devenu `p`, ou un autre composant : l'ancien est démonté, le nouveau créé.
3. **Même type = on garde l'élément** et on change seulement ses attributs, ses événements et ses enfants.
4. **Un enfant est reconnu par sa `key`, sinon par sa position.** Une liste qui change d'ordre utilise des `key` : ses
   éléments sont déplacés, pas recréés. Un enfant vide garde sa position.
5. **Plusieurs `setState` d'affilée donnent un seul rendu**, juste après le code en cours.
6. **Un composant en erreur garde son ancien affichage**, le reste de l'écran est mis à jour et le rendu suivant répare.

## Solutions écartées

- **Tout reconstruire à chaque changement** : le plus simple, mais focus et saisie perdus, et interdit par le sujet.
- **Chercher la plus petite suite de changements possible** (distance entre deux arbres) : beaucoup trop lent pour un écran
  entier (coût en n³).
- **Calculer le nombre minimal de déplacements dans une liste** (plus longue suite croissante) : plus rapide sur de très
  longues listes, mais bien plus difficile à expliquer pour un gain invisible ici.
- **Observer chaque donnée** (proxys, signaux) : pas de DOM virtuel, donc hors sujet.

## Conséquences

- Coût proportionnel au nombre d'éléments : environ 0,3 ms pour 100 boutons et 2 ms pour 1 000, mesuré dans Edge.
- Un élément qui change de parent est recréé : une animation de déplacement doit garder l'élément sous le même parent.
- Deux enfants de la même liste avec la même `key` : erreur claire plutôt qu'un affichage faux.
