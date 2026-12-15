# Règles du jeu

Ce fichier décrit **les règles appliquées par le serveur aujourd'hui**, en français simple. Il grandit à chaque étape.
Le détail technique est dans `docs/api.md`. Point de départ : les règles officielles de l'équipe (PDF) et les réponses
proposées dans le document « Règles du jeu : décisions à trancher » (numéros D1 à D46), **à valider par les 3 membres**.

| Étape | Contenu | État |
|---|---|---|
| 0 | Petits chevaux classiques | Fait |
| 1 | Traits des héros, blocage, relance après une capture | Fait (15/12/2026) |
| 2 | Pouvoirs des héros (un par tour) | À faire |
| 3 | Cartes Jour | À faire |
| 4 | Pièges | À faire |
| 5 | Tour Nocturne et cartes Nuit | À faire |

## Le but

De 2 à 4 joueurs. Chacun dirige 4 héros : Cheval, Chevalier, Mage, Voleur. Le premier qui amène ses 4 héros au centre gagne ;
les autres continuent pour le classement.

## Le tour

1. On lance le dé, puis on déplace un de ses héros. On a 60 secondes pour tout le tour.
2. Il faut un **6** pour sortir un héros de l'écurie.
3. Après un **6**, on relance. Au troisième 6 de suite, le tour s'arrête, mais les déplacements déjà faits sont gardés.
4. Si aucun héros ne peut bouger, la main passe.

## Capture

- Finir son déplacement sur un adversaire le renvoie à l'écurie, **et on relance le dé**. Un 6 qui capture ne donne qu'une
  seule relance.
- Pas de capture sur les cases à étoile, sur les cases de départ, ni dans un couloir.

## Blocage

- Deux héros d'un même joueur sur la même case du circuit forment un **blocage**, même sur une étoile ou un départ.
- Les adversaires ne peuvent ni s'y arrêter, ni passer au travers, ni sortir de l'écurie s'il est sur leur départ.
- Celui à qui il appartient peut passer au travers. Il ne peut pas y mettre un troisième héros.

## Traits des héros

Un trait agit tout seul, sans rien faire.

| Héros | Trait |
|---|---|
| **Cheval** | *Trot* : avec un 1, un 3 ou un 5, il avance d'une case de plus sur le circuit. Si cette case de plus est impossible (blocage adverse, deux de vos héros déjà dessus, ou entrée du couloir), il avance normalement |
| **Chevalier** | *Armure lourde* : il n'est capturé que par un déplacement fait avec un **6**. Avec une autre face, l'adversaire s'arrête à côté de lui, sur la même case, et le Chevalier n'est pas capturé |
| **Mage** | *Protection arcanique* : arrive avec les pouvoirs et les cartes (étape 2) |
| **Voleur** | *Marche ombragée* : arrive avec les pièges et le Tour Nocturne (étapes 4 et 5) |

## Arrivée

Comme aux petits chevaux : il faut le nombre exact pour entrer dans le couloir, sinon le héros recule de ce qui est en trop.
Dans le couloir, on avance case par case avec un 2, un 3, un 4, un 5 et enfin un 6.
